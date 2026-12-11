# Model Grid

The `SuperAdmin\Admin\Grid` class generates data tables from Eloquent models.

## Basic Usage

```php
use App\Models\Movie;
use SuperAdmin\Admin\Grid;

$grid = new Grid(new Movie());

$grid->column('id', 'ID')->sortable();
$grid->column('title', 'Title');
$grid->column('director', 'Director');
$grid->column('rate', 'Rate');
$grid->column('released', 'Released')->bool();
$grid->column('created_at', 'Created');

return $grid;
```

## Adding Columns

```php
// Basic column
$grid->column('title', 'Title');

// Shorthand syntax
$grid->title('Title');

// Multiple columns at once
$grid->columns('email', 'username', 'phone');

// JSON field
$grid->column('profile->mobile', 'Mobile');

// Relationship field (one-to-one)
$grid->column('profile.age', 'Age');

// Relationship field (method syntax)
$grid->profile()->age();
```

## Query Modification

```php
// Filter source data
$grid->model()->where('status', 1);

// Order results
$grid->model()->orderBy('id', 'desc');

// Limit results
$grid->model()->take(100);

// Eager load relationships
$grid->model()->with(['profile', 'tags']);
```

## Pagination

```php
// Set rows per page (default: 20)
$grid->paginate(15);

// Configure page size options
$grid->perPages([10, 20, 30, 50, 100]);

// Disable pagination
$grid->disablePagination();
```

## Disabling Features

```php
$grid->disableCreateButton();    // Hide "New" button
$grid->disableActions();         // Hide row action buttons
$grid->disableRowSelector();     // Hide row checkboxes
$grid->disableFilter();          // Hide filter button
$grid->disableExport();          // Hide export button
$grid->disablePagination();      // Hide pagination
$grid->disableColumnSelector();  // Hide column selector
```

## Scrolling and Selecting Rows

![A grid scrolled down and to the right, with two rows checked](images/grid-frozen-columns.png)

Long and wide grids stay easy to work with, in both templates:

- **Frozen header and footer.** The rows scroll inside a box whose bottom edge, horizontal scrollbar and slim pagination bar stay at the bottom of the window. Scrolling down first moves the page until the header row docks under the top bar, so the rows get almost the whole screen; then the rows scroll. Scrolling back up reverses this.
- **Frozen checkbox and Action columns.** The row checkboxes stay at the left edge and the **Action** column at the right edge while the other columns scroll sideways. A soft shadow on their inner edge shows that columns are scrolled underneath.
- **Checked rows.** A checked row gets a blue bar on its left edge and a tinted background: blue in Tailwind Light, the theme's selection colour in Bootstrap Classic. Click an empty part of a row to check or uncheck it. The header checkbox checks or unchecks every row on the page, and shows a dash when only some are checked.
- **Batch actions.** With rows checked, the **n items selected** button opens the batch actions. **Batch edit** opens the edit form of the first checked row and moves on to the next one after each save. **Batch delete** asks for confirmation, then deletes them all. See [Batch Actions](model-grid-actions.md#batch-actions).

### Turning the Frozen Parts Off

The header row, the pagination bar and the checkbox and **Action** columns are frozen by default. Each one has its own switch:

| Part | Turn it off with | What happens instead |
|---|---|---|
| Header row | `$grid->disableFixedHeader()` | The page scrolls the whole table, and the header row scrolls away with it. |
| Pagination bar | `$grid->disableFixedFooter()` | The bar sits below the last row. |
| Checkbox and **Action** columns | `$grid->disableFrozenColumns()` | Both columns scroll sideways with the other columns. |

```php
$grid->disableFixedHeader();     // the header row scrolls with the page
$grid->disableFixedFooter();     // the pagination bar sits below the table
$grid->disableFrozenColumns();   // the checkbox and Action columns scroll sideways
```

To turn a part off for every grid, call it from `Grid::init()` in `app/Admin/bootstrap.php`:

```php
use SuperAdmin\Admin\Grid;

Grid::init(function (Grid $grid) {
    $grid->disableFrozenColumns();
});
```

Pass `false` to turn a part back on for one grid, for example `$grid->disableFrozenColumns(false)`. Checked rows and batch actions work whichever parts are frozen.

> `disableFixedFooter()` and `disableFrozenColumns()` need version 2.0.8 or later. On older versions, use `$grid->fixedFooter(false)` for the pagination bar; the columns cannot be unfrozen there.

## Layout Options

For the frozen header row, pagination bar and columns, see [Turning the Frozen Parts Off](#turning-the-frozen-parts-off).

```php
// Fix first N and last N columns when scrolling horizontally
$grid->fixColumns(3, -2);

// Enable double-click to edit
$grid->enableDblClick();
```

## Relationships

### One-to-One

```php
// Model: User belongsTo Profile
$grid->column('profile.age', 'Age');
$grid->column('profile.address', 'Address');
```

### One-to-Many

```php
$grid->column('comments', 'Comments')->display(function ($comments) {
    return count($comments);
});
```

### Many-to-Many

```php
$grid->column('tags', 'Tags')->pluck('name')->label();
```

## Collection Callback

Modify the entire collection before rendering:

```php
$grid->model()->collection(function ($collection) {
    foreach ($collection as $item) {
        $item->full_name = $item->first_name . ' ' . $item->last_name;
    }
    return $collection;
});

$grid->column('full_name', 'Full Name');
```

See also:
- [Column Usage](model-grid-column.md)
- [Column Display](model-grid-column-display.md)
- [Filters](model-grid-filters.md)
- [Actions](model-grid-actions.md)
- [Grid Tools](model-grid-tools.md)
