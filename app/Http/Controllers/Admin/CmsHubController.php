<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\CmsBlock;
use App\Models\CmsPage;
use App\Models\CmsRevision;
use App\Models\User;
use App\Support\CmsWorkflow;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\Request;
use Illuminate\View\View;

class CmsHubController extends Controller
{
    public const TAB_REVISIONS = 'revisions';

    public const TAB_APPROVALS = 'approvals';

    public const TAB_BLOCKS = 'blocks';

    public const TAB_PAGES = 'pages';

    public function index(Request $request): View
    {
        /** @var User $user */
        $user = $request->user();

        $canApprovals = $user->hasFullAdminAccess() || $user->isManager();
        $canManageStructure = $user->hasFullAdminAccess();

        $tab = $this->resolveTab(
            (string) $request->query('tab', self::TAB_REVISIONS),
            $canApprovals,
            $canManageStructure
        );

        $data = [
            'user' => $user,
            'tab' => $tab,
            'canApprovals' => $canApprovals,
            'canManageStructure' => $canManageStructure,
            'canCreateRevision' => $this->canCreateRevision($user),
            'pendingApprovalsCount' => $canApprovals ? CmsWorkflow::pendingApprovalsCount($user) : 0,
            'revisions' => null,
            'approvals' => null,
            'blocks' => null,
            'pages' => null,
            'statuses' => [],
        ];

        if ($tab === self::TAB_REVISIONS) {
            $query = $this->scopedRevisionsQuery($user)
                ->with(['block.page', 'author'])
                ->withCount('approvals');

            if ($request->filled('status')) {
                $query->where('status', $request->string('status'));
            }

            $data['revisions'] = $query->latest('id')->paginate(20)->withQueryString();
            $data['statuses'] = $this->statusOptions();
        }

        if ($tab === self::TAB_APPROVALS) {
            abort_unless($canApprovals, 403);

            $data['approvals'] = CmsWorkflow::pendingApprovalsQuery($user)
                ->latest('submitted_at')
                ->paginate(20)
                ->withQueryString();
        }

        if ($tab === self::TAB_BLOCKS) {
            abort_unless($canManageStructure, 403);

            $data['blocks'] = CmsBlock::query()
                ->with('page')
                ->when($request->filled('q'), function ($query) use ($request) {
                    $term = '%'.$request->string('q').'%';
                    $query->where(function ($q) use ($term) {
                        $q->where('block_key', 'like', $term)
                            ->orWhere('label', 'like', $term)
                            ->orWhereHas('page', fn ($p) => $p->where('label', 'like', $term));
                    });
                })
                ->orderBy('cms_page_id')
                ->orderBy('block_key')
                ->paginate(30)
                ->withQueryString();
        }

        if ($tab === self::TAB_PAGES) {
            abort_unless($canManageStructure, 403);

            $data['pages'] = CmsPage::query()
                ->when($request->filled('q'), function ($query) use ($request) {
                    $term = '%'.$request->string('q').'%';
                    $query->where(function ($q) use ($term) {
                        $q->where('route_name', 'like', $term)
                            ->orWhere('label', 'like', $term)
                            ->orWhere('view_path', 'like', $term);
                    });
                })
                ->orderBy('label')
                ->paginate(30)
                ->withQueryString();
        }

        return view('admin.cms.index', $data);
    }

    protected function resolveTab(string $tab, bool $canApprovals, bool $canManageStructure): string
    {
        $allowed = [self::TAB_REVISIONS];

        if ($canApprovals) {
            $allowed[] = self::TAB_APPROVALS;
        }

        if ($canManageStructure) {
            $allowed[] = self::TAB_BLOCKS;
            $allowed[] = self::TAB_PAGES;
        }

        return in_array($tab, $allowed, true) ? $tab : self::TAB_REVISIONS;
    }

    protected function canCreateRevision(User $user): bool
    {
        if ($user->hasFullAdminAccess()) {
            return true;
        }

        return $user->pages()->wherePivot('can_edit', true)->exists();
    }

    protected function scopedRevisionsQuery(User $user): Builder
    {
        $query = CmsRevision::query();

        if ($user->hasFullAdminAccess()) {
            return $query;
        }

        if ($user->isManager()) {
            return $query
                ->whereHas('block.page.users', function (Builder $userQuery) use ($user) {
                    $userQuery
                        ->where('users.id', $user->id)
                        ->where(function (Builder $b) {
                            $b->where('cms_page_user.can_edit', true)
                                ->orWhere('cms_page_user.can_approve', true);
                        });
                })
                ->whereHas('author', function (Builder $authorQuery) use ($user) {
                    $authorQuery->where('manager_id', $user->id)->orWhere('id', $user->id);
                });
        }

        return $query->where('created_by', $user->id);
    }

    /**
     * @return array<string, string>
     */
    protected function statusOptions(): array
    {
        return [
            CmsRevision::STATUS_DRAFT => 'Rascunho',
            CmsRevision::STATUS_PENDING_MANAGER => 'Aguardando gestor',
            CmsRevision::STATUS_PENDING_SUPER_ADMIN => 'Aguardando super-admin',
            CmsRevision::STATUS_REJECTED => 'Rejeitado',
            CmsRevision::STATUS_PUBLISHED => 'Publicado',
        ];
    }
}
