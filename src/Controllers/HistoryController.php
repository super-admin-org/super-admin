<?php

namespace SuperAdmin\Admin\Controllers;

use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Routing\Controller;
use Illuminate\Support\Facades\Log;
use SuperAdmin\Admin\Auth\Database\ChangeRecord;
use SuperAdmin\Admin\Auth\Permission;
use SuperAdmin\Admin\Facades\Admin;
use SuperAdmin\Admin\Grid;
use SuperAdmin\Admin\History\RollbackException;
use SuperAdmin\Admin\Layout\Content;
use Throwable;

/**
 * Admin > Change history: what changed in the panel, and rolling it back.
 * For administrators only, because it shows the data of every page.
 */
class HistoryController extends Controller
{
    public function index(Content $content): Content
    {
        $this->authorizeAdministrator();

        return $content
            ->title(admin_text('history.title'))
            ->description(admin_text('history.description'))
            ->body(Admin::history()->canStore() ? $this->grid() : e(admin_text('history.not_migrated')));
    }

    /**
     * @param  int|string  $id
     */
    public function show($id, Content $content): Content
    {
        $this->authorizeAdministrator();

        $history = Admin::history();
        $record = ChangeRecord::query()->findOrFail($id);
        $batch = $history->batchOf($record);

        return $content
            ->title(admin_text('history.title'))
            ->description($history->label($record))
            ->body(view('admin::history', [
                'record' => $record,
                'label' => $history->label($record),
                'action' => admin_text('history.actions.'.$record->action),
                'rows' => $this->rows($record),
                'batch' => $batch->map(fn ($entry) => [
                    'id' => $entry->id,
                    'label' => $history->label($entry),
                    'action' => admin_text('history.actions.'.$entry->action),
                    'current' => $entry->is($record),
                ]),
                'canRollBackBatch' => $batch->count() > 1 && $batch->every(fn ($entry) => $entry->rolled_back_at === null),
                'conflicts' => (array) session('admin.history.conflicts', []),
                'conflictScope' => session('admin.history.scope', 'entry'),
            ]));
    }

    /**
     * @param  int|string  $id
     */
    public function rollback(Request $request, $id): RedirectResponse
    {
        $this->authorizeAdministrator();

        $request->validate(['scope' => ['required', 'in:entry,batch']]);

        $history = Admin::history();
        $record = ChangeRecord::query()->findOrFail($id);
        $records = $request->input('scope') === 'batch' ? $history->batchOf($record) : collect([$record]);
        $back = redirect()->route('admin.auth.history.show', $record->id);

        try {
            if (! $request->boolean('confirmed') && $conflicts = $history->conflicts($records)) {
                return $back
                    ->with('admin.history.conflicts', $conflicts)
                    ->with('admin.history.scope', $request->input('scope'));
            }

            $notes = $history->rollback($records);
        } catch (RollbackException $exception) {
            admin_error(admin_text('history.failed'), e($exception->getMessage()));

            return $back;
        } catch (Throwable $exception) {
            // Database errors can hold values of the record, so they go to the log only.
            Log::error('Rolling back change history entry '.$record->id.' failed.', ['exception' => $exception]);
            admin_error(admin_text('history.failed'), admin_text('history.failed_help'));

            return $back;
        }

        if ($notes) {
            admin_warning(admin_text('history.done'), implode('<br>', array_map('e', $notes)));
        } else {
            admin_toastr(admin_text('history.done'));
        }

        return $back;
    }

    protected function grid(): Grid
    {
        $grid = new Grid(new ChangeRecord);

        $grid->model()->orderBy('id', 'DESC');

        $grid->column('id', 'ID')->sortable();
        $grid->column('created_at', admin_text('history.when'));
        $grid->column('user_name', admin_text('history.who'));
        $grid->column('action', admin_text('history.action'))->display(function ($action) {
            return e(admin_text('history.actions.'.$action));
        });
        $grid->column('subject_type', admin_text('history.record'))->display(function () {
            return e(Admin::history()->label($this));
        });
        $grid->column('fields', admin_text('history.fields'))->display(function () {
            $fields = $this->relation ? [$this->relation] : array_keys($this->new_values ?? $this->old_values ?? []);

            return $this->action === ChangeRecord::FILE ? '' : e(implode(', ', array_slice($fields, 0, 5)).(count($fields) > 5 ? ', …' : ''));
        });
        $grid->column('ip', 'IP');
        $grid->column('rolled_back_at', admin_text('history.state'))->display(function ($rolledBackAt) {
            if ($rolledBackAt) {
                return '<span class="badge bg-secondary">'.e(admin_text('history.rolled_back')).'</span>';
            }

            return $this->rollback_of ? '<span class="badge bg-info">'.e(admin_text('history.is_rollback', ['id' => $this->rollback_of])).'</span>' : '';
        });

        $grid->disableCreateButton();
        $grid->disableBatchActions();

        $grid->actions(function (Grid\Displayers\Actions\Actions $actions) {
            $actions->disableEdit();
            $actions->disableDelete();
        });

        $grid->filter(function (Grid\Filter $filter) {
            $filter->like('user_name', admin_text('history.who'));
            $filter->equal('action', admin_text('history.action'))->select(collect([
                ChangeRecord::CREATED, ChangeRecord::UPDATED, ChangeRecord::DELETED, ChangeRecord::RELATION, ChangeRecord::FILE,
            ])->mapWithKeys(fn ($action) => [$action => admin_text('history.actions.'.$action)])->all());
            $filter->like('subject_type', admin_text('history.model'));
            $filter->equal('subject_id', admin_text('history.record_id'));
            $filter->between('created_at', admin_text('history.when'))->datetime();
        });

        return $grid;
    }

    /**
     * The fields of an entry with their old and new values, as text.
     *
     * @return array<int, array{field: string, old: string, new: string}>
     */
    protected function rows(ChangeRecord $record): array
    {
        if ($record->relation) {
            return [[
                'field' => $record->relation,
                'old' => $this->links($record->old_values),
                'new' => $this->links($record->new_values),
            ]];
        }

        $fields = array_unique(array_merge(array_keys($record->old_values ?? []), array_keys($record->new_values ?? [])));

        return array_values(array_map(fn ($field) => [
            'field' => (string) $field,
            'old' => $this->text($record->old_values[$field] ?? null),
            'new' => $this->text($record->new_values[$field] ?? null),
        ], $fields));
    }

    protected function links(?array $links): string
    {
        return implode(', ', array_map(
            fn ($id, $values) => '#'.$id.($values ? ' '.json_encode($values, JSON_UNESCAPED_UNICODE) : ''),
            array_keys($links ?? []),
            $links ?? []
        ));
    }

    /**
     * @param  mixed  $value
     */
    protected function text($value): string
    {
        if ($value === null) {
            return '';
        }

        return is_scalar($value) ? (is_bool($value) ? (string) (int) $value : (string) $value) : (string) json_encode($value, JSON_UNESCAPED_UNICODE);
    }

    protected function authorizeAdministrator(): void
    {
        if (! Permission::isAdministrator()) {
            Permission::error();
        }
    }
}
