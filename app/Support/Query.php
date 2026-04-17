<?php

namespace App\Support;

use PDO;
use RuntimeException;

/**
 * ┌─────────────────────────────────────────────────────────────────────────┐
 * │                        StackCTL – Query Class                          │
 * │                         /app/Support/Query.php                         │
 * ├─────────────────────────────────────────────────────────────────────────┤
 * │                                                                         │
 * │  Query is StackCTL's database layer. Think of it as a lightweight      │
 * │  alternative to Laravel's Eloquent — you get the clean fluent          │
 * │  chaining syntax without the magic, hidden behavior, or complexity.    │
 * │                                                                         │
 * │  Everything Query does is explicit and traceable. You can read this    │
 * │  file top to bottom and understand every step.                         │
 * │                                                                         │
 * │  This class handles ALL database communication — reads AND writes.     │
 * │  You should never need to write raw SQL in a controller.               │
 * │                                                                         │
 * ├─────────────────────────────────────────────────────────────────────────┤
 * │  QUICK REFERENCE                                                        │
 * │                                                                         │
 * │  READ                                                                   │
 * │  ──────────────────────────────────────────────────────────────────    │
 * │  Query::table('users')->get();                 // all rows             │
 * │  Query::table('users')->find(1);               // by ID                │
 * │  Query::table('users')->where('role','admin')  // filter               │
 * │                       ->first();               // first match          │
 * │  Query::table('users')->count();               // total rows           │
 * │                                                                         │
 * │  WRITE                                                                  │
 * │  ──────────────────────────────────────────────────────────────────    │
 * │  Query::table('users')->insert([...]);         // create, returns ID   │
 * │  Query::table('users')->where('id',1)                                  │
 * │                       ->update([...]);         // update matching rows  │
 * │  Query::table('users')->where('id',1)                                  │
 * │                       ->delete();              // delete matching rows  │
 * │                                                                         │
 * │  TRANSACTIONS                                                           │
 * │  ──────────────────────────────────────────────────────────────────    │
 * │  Query::begin();                               // start transaction     │
 * │  Query::commit();                              // persist all writes    │
 * │  Query::rollback();                            // undo all writes       │
 * │                                                                         │
 * │  PAGINATION                                                             │
 * │  ──────────────────────────────────────────────────────────────────    │
 * │  Query::table('articles')->paginate(15);       // 15 per page          │
 * │  $results->data        // the records                                  │
 * │  $results->total       // total record count                           │
 * │  $results->perPage     // records per page                             │
 * │  $results->currentPage // current page number                          │
 * │  $results->lastPage    // total pages                                  │
 * │  $results->hasNext     // bool                                         │
 * │  $results->hasPrev     // bool                                         │
 * └─────────────────────────────────────────────────────────────────────────┘
 */
class Query
{
    // ─────────────────────────────────────────────────────────────────────
    // Internal State
    // These properties hold the query being built up through chaining.
    // You normally won't interact with these directly.
    // ─────────────────────────────────────────────────────────────────────

    /** @var PDO The shared database connection from the App container */
    protected PDO $pdo;

    /** @var string The table being queried */
    protected string $table;

    /** @var array Columns to SELECT (defaults to all: *) */
    protected array $selects = ['*'];

    /** @var array WHERE conditions — each entry is [column, operator, value] */
    protected array $wheres = [];

    /** @var array WHERE IN conditions — each entry is [column, [values]] */
    protected array $whereIns = [];

    /** @var array ORDER BY clauses — each entry is [column, direction] */
    protected array $orders = [];

    /** @var int|null LIMIT — max rows to return */
    protected ?int $limitCount = null;

    /** @var int|null OFFSET — rows to skip (used for pagination) */
    protected ?int $offsetCount = null;

    /** @var array Relationship definitions added by ->user() or ->with() */
    protected array $relations = [];

    /** @var array PDO bound parameters — prevents SQL injection */
    protected array $bindings = [];


    // ─────────────────────────────────────────────────────────────────────
    // Entry Point
    // ─────────────────────────────────────────────────────────────────────

    /**
     * Start a new query against a database table.
     *
     * This is always the first call in a Query chain. It pulls the shared
     * PDO connection from the App container (already established in bootstrap)
     * so no second connection is opened.
     *
     * Usage:
     *   Query::table('users')
     *   Query::table('bookings')
     *
     * @param  string  $table  The database table to query.
     * @return static          A fresh Query instance ready for chaining.
     */
    public static function table(string $table): static
    {
        $instance        = new static();
        $instance->pdo   = \Core\App::get('db'); // Reuse the shared connection from bootstrap
        $instance->table = $table;
        return $instance;
    }


    // ─────────────────────────────────────────────────────────────────────
    // Column Selection
    // ─────────────────────────────────────────────────────────────────────

    /**
     * Specify which columns to SELECT.
     *
     * By default all columns are returned (*). Use this to limit what
     * comes back — especially useful in large tables or when joining.
     *
     * Usage:
     *   ->select(['id', 'title', 'slug'])
     *   ->select(['id', 'email', 'role'])
     *
     * @param  array   $columns  Column names to include in the result.
     * @return static            The current Query instance (for chaining).
     */
    public function select(array $columns): static
    {
        $this->selects = $columns;
        return $this;
    }


    // ─────────────────────────────────────────────────────────────────────
    // Filtering
    // ─────────────────────────────────────────────────────────────────────

    /**
     * Add a WHERE condition to filter results.
     *
     * Supports two calling styles:
     *
     *   Simple equality (most common):
     *     ->where('role', 'admin')
     *     ->where('is_active', 1)
     *
     *   Custom operator:
     *     ->where('created_at', '>', '2024-01-01')
     *     ->where('price', '<=', 100)
     *     ->where('name', 'LIKE', '%john%')
     *
     * Chain multiple where() calls — they are combined with AND.
     *
     * @param  string  $column    Column to filter on.
     * @param  mixed   $operator  Value (2-arg form) or operator (3-arg form).
     * @param  mixed   $value     Value to compare against (3-arg form only).
     * @return static             The current Query instance (for chaining).
     */
    public function where(string $column, mixed $operator, mixed $value = null): static
    {
        // Only assume equality shorthand if exactly 2 arguments were passed
        // ->where('email', 'test@test.com')     → email = ?
        // ->where('verified_at', '!=', null)    → verified_at IS NOT NULL
        if (func_num_args() === 2) {
            $value    = $operator;
            $operator = '=';
        }

        $this->wheres[] = [$column, $operator, $value];
        return $this;
    }

    /**
     * Add a WHERE IN condition to match any value in a list.
     *
     * Usage:
     *   ->whereIn('id', [1, 2, 3])
     *   ->whereIn('status', ['active', 'pending'])
     *
     * @param  string  $column  Column to filter on.
     * @param  array   $values  List of acceptable values.
     * @return static           The current Query instance (for chaining).
     */
    public function whereIn(string $column, array $values): static
    {
        $this->whereIns[] = [$column, $values];
        return $this;
    }


    // ─────────────────────────────────────────────────────────────────────
    // Sorting, Limiting, Offsetting
    // ─────────────────────────────────────────────────────────────────────

    /**
     * Sort results by a column.
     *
     * Usage:
     *   ->orderBy('created_at', 'DESC')   // newest first
     *   ->orderBy('name')                 // alphabetical (ASC default)
     *
     * @param  string  $column     Column to sort by.
     * @param  string  $direction  'ASC' or 'DESC'. Defaults to 'ASC'.
     * @return static              The current Query instance (for chaining).
     */
    public function orderBy(string $column, string $direction = 'ASC'): static
    {
        $direction      = strtoupper($direction) === 'DESC' ? 'DESC' : 'ASC';
        $this->orders[] = [$column, $direction];
        return $this;
    }

    /**
     * Limit the number of rows returned.
     *
     * Usage:
     *   ->limit(10)
     *
     * @param  int     $count  Max rows to return.
     * @return static          The current Query instance (for chaining).
     */
    public function limit(int $count): static
    {
        $this->limitCount = $count;
        return $this;
    }

    /**
     * Skip a number of rows before returning results.
     *
     * Pair with limit() for pagination:
     *   ->limit(10)->offset(20)   // page 3 of 10-per-page
     *
     * @param  int     $count  Rows to skip.
     * @return static          The current Query instance (for chaining).
     */
    public function offset(int $count): static
    {
        $this->offsetCount = $count;
        return $this;
    }


    // ─────────────────────────────────────────────────────────────────────
    // Relationships
    // ─────────────────────────────────────────────────────────────────────

    /**
     * Join a related user record via a foreign key column.
     *
     * The most common relationship in StackCTL. Use this when a table
     * has a column that references the users table (created_by, owner_id, etc).
     *
     * Usage:
     *   ->user('created_by', 'display_name')    // attach one field
     *   ->user('created_by', '*')               // attach full user row
     *   ->user('created_by', 'display_name')    // chain multiple
     *   ->user('approved_by', 'display_name')
     *
     * Result properties:
     *   $row->created_by_display_name   // when field is a column name
     *   $row->created_by_user           // when field is '*'
     *
     * @param  string  $column  Foreign key column on the current table.
     * @param  string  $field   Column from users table, or '*' for full row.
     * @return static           The current Query instance (for chaining).
     */
    public function user(string $column, string $field = 'display_name'): static
    {
        $this->relations[] = [
            'type'   => 'user',
            'column' => $column,
            'field'  => $field,
        ];
        return $this;
    }

    /**
     * Define custom relationships to tables other than users.
     *
     * Usage:
     *   ->with([
     *       'category_id' => 'categories.name',
     *       'location_id' => 'locations.city',
     *   ])
     *
     * Each key is the foreign key on the current table.
     * Each value is 'related_table.column_to_return'.
     *
     * @param  array   $relations  Map of [foreign_key => 'table.column'].
     * @return static              The current Query instance (for chaining).
     */
    public function with(array $relations): static
    {
        foreach ($relations as $column => $target) {
            [$relTable, $relField] = explode('.', $target, 2);

            $this->relations[] = [
                'type'     => 'custom',
                'column'   => $column,
                'relTable' => $relTable,
                'field'    => $relField,
            ];
        }
        return $this;
    }


    // ─────────────────────────────────────────────────────────────────────
    // Read Operations
    // ─────────────────────────────────────────────────────────────────────

    /**
     * Execute the query and return all matching rows.
     *
     * Usage:
     *   $users = Query::table('users')->get();
     *
     *   $admins = Query::table('users')
     *       ->where('role', 'admin')
     *       ->orderBy('created_at', 'DESC')
     *       ->get();
     *
     * @return array  Array of result objects. Empty array if none found.
     */
    public function get(): array
    {
        $sql     = $this->buildSelect();
        $stmt    = $this->pdo->prepare($sql);
        $stmt->execute($this->bindings);
        $results = $stmt->fetchAll(PDO::FETCH_OBJ);

        return $this->resolveRelations($results);
    }

    /**
     * Execute the query and return the first matching row only.
     *
     * Applies LIMIT 1 automatically. Returns null if nothing is found —
     * always check the result before using it.
     *
     * Usage:
     *   $user = Query::table('users')->where('email', $email)->first();
     *
     *   if (!$user) {
     *       abort(404);
     *   }
     *
     * @return object|null  A single result object, or null.
     */
    public function first(): object|null
    {
        $this->limitCount = 1;
        $results          = $this->get();
        return $results[0] ?? null;
    }

    /**
     * Find a single row by its primary key (id).
     *
     * Shorthand for ->where('id', $id)->first().
     *
     * Usage:
     *   $user = Query::table('users')->find(5);
     *
     * @param  int          $id  The primary key to look up.
     * @return object|null       The matching row, or null.
     */
    public function find(int $id): object|null
    {
        return $this->where('id', $id)->first();
    }

    /**
     * Return the total count of matching rows.
     *
     * Runs COUNT(*) — does not fetch full rows, so it's efficient.
     *
     * Usage:
     *   $total = Query::table('users')->count();
     *   $total = Query::table('users')->where('role', 'admin')->count();
     *
     * @return int  Number of matching rows.
     */
    public function count(): int
    {
        $originalSelects = $this->selects;
        $this->selects   = ['COUNT(*) as aggregate'];

        $sql    = $this->buildSelect();
        $stmt   = $this->pdo->prepare($sql);
        $stmt->execute($this->bindings);
        $result = $stmt->fetch(PDO::FETCH_OBJ);

        $this->selects = $originalSelects;

        return (int) ($result->aggregate ?? 0);
    }

    /**
     * Paginate results — returns a pagination object instead of a plain array.
     *
     * Reads the current page from ?page= in the URL.
     * Automatically applies LIMIT and OFFSET based on page and perPage.
     *
     * Usage:
     *   $results = Query::table('articles')
     *       ->orderBy('created_at', 'DESC')
     *       ->paginate(15);
     *
     *   // In your view:
     *   foreach ($results->data as $article) { ... }
     *   <?= paginate($results) ?>
     *
     * @param  int  $perPage  Records per page. Defaults to 15.
     * @return object         Pagination object with data and metadata.
     */
    public function paginate(int $perPage = 15): object
    {
        $currentPage = max(1, (int)($_GET['page'] ?? 1));
        $offset      = ($currentPage - 1) * $perPage;

        // Get total count before applying limit/offset
        $total    = $this->count();
        $lastPage = (int) ceil($total / $perPage);

        // Fetch the page of results
        $this->limitCount  = $perPage;
        $this->offsetCount = $offset;
        $data              = $this->get();

        return (object) [
            'data'        => $data,
            'total'       => $total,
            'perPage'     => $perPage,
            'currentPage' => $currentPage,
            'lastPage'    => max(1, $lastPage),
            'hasNext'     => $currentPage < $lastPage,
            'hasPrev'     => $currentPage > 1,
        ];
    }

    // ─────────────────────────────────────────────────────────────────────
    // Write Operations
    // ─────────────────────────────────────────────────────────────────────

    /**
     * Insert a new row into the table.
     *
     * Pass an associative array of column => value pairs.
     * Returns the ID of the newly created row — useful for redirecting
     * to the new record or chaining further actions.
     *
     * Usage:
     *   $id = Query::table('users')->insert([
     *       'first_name' => 'Jane',
     *       'email'      => 'jane@example.com',
     *       'role'       => 'contributor',
     *   ]);
     *
     * @param  array  $data  Associative array of column => value pairs.
     * @return int           The ID of the newly inserted row.
     */
    public function insert(array $data): int
    {
        $columns      = implode(', ', array_map(fn($col) => "`{$col}`", array_keys($data)));
        $placeholders = implode(', ', array_fill(0, count($data), '?'));

        $sql  = "INSERT INTO `{$this->table}` ({$columns}) VALUES ({$placeholders})";
        $stmt = $this->pdo->prepare($sql);
        $stmt->execute(array_values($data));

        return (int) $this->pdo->lastInsertId();
    }

    /**
     * Update rows matching the current WHERE conditions.
     *
     * Pass an associative array of column => value pairs to set.
     *
     * ⚠️ A WHERE condition is required. If none is set, this will throw
     * an exception to prevent accidentally updating every row in the table.
     *
     * Usage:
     *   Query::table('users')
     *       ->where('id', $id)
     *       ->update(['role' => 'admin']);
     *
     *   Query::table('users')
     *       ->where('id', $id)
     *       ->update([
     *           'first_name' => 'Jane',
     *           'email'      => 'jane@example.com',
     *       ]);
     *
     * @param  array  $data  Associative array of column => value to set.
     * @return bool          True on success.
     * @throws RuntimeException  If no WHERE condition is set.
     */
    public function update(array $data): bool
    {
        $this->requireWhere('update');

        $setParts  = array_map(fn($col) => "`{$col}` = ?", array_keys($data));
        $setClause = implode(', ', $setParts);
        $setValues = array_values($data);

        // Build WHERE — this populates $this->bindings with WHERE values
        $this->bindings = [];
        $where          = $this->buildWhere();

        $sql  = "UPDATE `{$this->table}` SET {$setClause}{$where}";
        $stmt = $this->pdo->prepare($sql);

        // SET values must come before WHERE values in the binding order
        return $stmt->execute(array_merge($setValues, $this->bindings));
    }

    /**
     * Delete rows matching the current WHERE conditions.
     *
     * ⚠️ A WHERE condition is required. If none is set, this will throw
     * an exception to prevent accidentally wiping the entire table.
     *
     * Usage:
     *   Query::table('users')
     *       ->where('id', $id)
     *       ->delete();
     *
     * @return bool  True on success.
     * @throws RuntimeException  If no WHERE condition is set.
     */
    public function delete(): bool
    {
        $this->requireWhere('delete');

        $this->bindings = [];
        $where          = $this->buildWhere();

        $sql  = "DELETE FROM `{$this->table}`{$where}";
        $stmt = $this->pdo->prepare($sql);

        return $stmt->execute($this->bindings);
    }


    // ─────────────────────────────────────────────────────────────────────
    // Transactions
    // Use when multiple writes must succeed or fail together.
    // Always pair begin() with either commit() or rollback().
    //
    // Usage:
    //   try {
    //       Query::begin();
    //       Query::table('users')->insert([...]);
    //       Query::table('email_verifications')->insert([...]);
    //       Query::commit();
    //   } catch (\Throwable $e) {
    //       Query::rollback();
    //       throw $e;
    //   }
    // ─────────────────────────────────────────────────────────────────────

    /**
     * Begin a database transaction.
     *
     * All queries after this call are held until commit() is called.
     * If anything fails, call rollback() to undo all of them.
     *
     * @return void
     */
    public static function begin(): void
    {
        \Core\App::get('db')->beginTransaction();
    }

    /**
     * Commit the current transaction.
     *
     * Persists all queries made since begin() was called.
     *
     * @return void
     */
    public static function commit(): void
    {
        \Core\App::get('db')->commit();
    }

    /**
     * Roll back the current transaction.
     *
     * Discards all queries made since begin() was called.
     * Always call this in a catch block when using transactions.
     *
     * @return void
     */
    public static function rollback(): void
    {
        \Core\App::get('db')->rollBack();
    }


    // ─────────────────────────────────────────────────────────────────────
    // SQL Builder (Internal)
    // Compiles the fluent chain into raw SQL strings.
    // These are called by the read/write methods — not directly.
    // ─────────────────────────────────────────────────────────────────────

    /**
     * Compile the full SELECT SQL statement.
     *
     * @return string  The compiled SQL with ? placeholders.
     */
    protected function buildSelect(): string
    {
        $this->bindings = [];

        $this->buildAliases(); // pre-generate before columns and joins
        $columns = $this->buildColumns();
        $joins   = $this->buildJoins();
        $where   = $this->buildWhere();
        $order   = $this->buildOrder();
        $limit   = $this->limitCount  !== null ? " LIMIT {$this->limitCount}"   : '';
        $offset  = $this->offsetCount !== null ? " OFFSET {$this->offsetCount}" : '';

        return "SELECT {$columns} FROM `{$this->table}`{$joins}{$where}{$order}{$limit}{$offset}";
    }

    /**
     * Build the SELECT column list, including relation columns from JOINs.
     *
     * @return string  Comma-separated column expressions.
     */
    protected function buildAliases(): void
    {
        foreach ($this->relations as $index => $rel) {
            $joinTable = $rel['type'] === 'user' ? 'users' : $rel['relTable'];
            $this->relations[$index]['joinAlias'] = "{$joinTable}_{$index}";
        }
    }
    protected function buildColumns(): string
    {
        $cols = array_map(
            fn($c) => $c === '*' ? "`{$this->table}`.*" : $c,
            $this->selects
        );

        foreach ($this->relations as $rel) {
            if ($rel['field'] === '*') continue;

            $alias  = $rel['joinAlias'];
            $colAs  = "{$rel['column']}_{$rel['field']}";
            $cols[] = "`{$alias}`.`{$rel['field']}` AS `{$colAs}`";
        }

        return implode(', ', $cols);
    }

    /**
     * Build LEFT JOIN clauses for all defined relationships.
     *
     * Uses LEFT JOIN so rows are still returned when the related record
     * doesn't exist (e.g. a nullable foreign key like approved_by).
     *
     * @return string  JOIN SQL string, or empty string if no relations.
     */
    protected function buildJoins(): string
    {
        $joins = '';

        foreach ($this->relations as $index => $rel) {
            $joinTable = $rel['type'] === 'user' ? 'users' : $rel['relTable'];
            $alias     = "{$joinTable}_{$index}"; // unique alias prevents duplicate table errors

            $joins .= " LEFT JOIN `{$joinTable}` AS `{$alias}`"
                . " ON `{$this->table}`.`{$rel['column']}` = `{$alias}`.`id`";

            $this->relations[$index]['joinAlias'] = $alias;
        }

        return $joins;
    }

    /**
     * Build the WHERE clause from all where() and whereIn() calls.
     *
     * Values are always bound via PDO parameters — never interpolated
     * into the SQL string directly. This prevents SQL injection.
     *
     * @return string  WHERE SQL string, or empty string if no conditions.
     */
    protected function buildWhere(): string
    {
        $parts = [];

        foreach ($this->wheres as [$column, $operator, $value]) {

            // Handle NULL values properly
            if ($value === null) {

                if ($operator === '=' || strtoupper($operator) === 'IS') {
                    $parts[] = "`{$this->table}`.`{$column}` IS NULL";
                } elseif ($operator === '!=' || $operator === '<>' || strtoupper($operator) === 'IS NOT') {
                    $parts[] = "`{$this->table}`.`{$column}` IS NOT NULL";
                } else {
                    throw new \RuntimeException("Invalid operator '{$operator}' for NULL value.");
                }

                continue;
            }

            // Normal condition
            $parts[]          = "`{$this->table}`.`{$column}` {$operator} ?";
            $this->bindings[] = $value;
        }

        foreach ($this->whereIns as [$column, $values]) {
            $placeholders   = implode(', ', array_fill(0, count($values), '?'));
            $parts[]        = "`{$this->table}`.`{$column}` IN ({$placeholders})";
            $this->bindings = array_merge($this->bindings, $values);
        }

        return $parts ? ' WHERE ' . implode(' AND ', $parts) : '';
    }

    /**
     * Build the ORDER BY clause from all orderBy() calls.
     *
     * @return string  ORDER BY SQL string, or empty string if not set.
     */
    protected function buildOrder(): string
    {
        if (empty($this->orders)) return '';

        $parts = array_map(
            fn($order) => "`{$this->table}`.`{$order[0]}` {$order[1]}",
            $this->orders
        );

        return ' ORDER BY ' . implode(', ', $parts);
    }

    /**
     * Guard against write operations with no WHERE clause.
     *
     * Called internally by update() and delete() before executing.
     * Throws a RuntimeException rather than silently wiping data.
     *
     * @param  string  $operation  'update' or 'delete'.
     * @throws RuntimeException
     */
    protected function requireWhere(string $operation): void
    {
        if (empty($this->wheres) && empty($this->whereIns)) {
            throw new RuntimeException(
                "Query::{$operation}() requires at least one where() condition. " .
                "If you truly need to {$operation} all rows, use a raw PDO query."
            );
        }
    }


    // ─────────────────────────────────────────────────────────────────────
    // Relationship Resolution (Internal)
    // Handles post-fetch attachment of related data.
    // ─────────────────────────────────────────────────────────────────────

    /**
     * Attach related data to results after fetching.
     *
     * Most relations are resolved via JOIN in buildJoins/buildColumns.
     * The only exception is field = '*' (full row), which requires a
     * separate query per result row.
     *
     * @param  array  $results  Raw result set from get().
     * @return array            Results with relation data attached.
     */
    protected function resolveRelations(array $results): array
    {
        if (empty($results) || empty($this->relations)) {
            return $results;
        }

        foreach ($this->relations as $rel) {
            if ($rel['field'] !== '*') continue; // Already handled via JOIN

            $joinTable = $rel['type'] === 'user' ? 'users' : $rel['relTable'];
            $propName  = "{$rel['column']}_user";

            foreach ($results as $row) {
                $foreignKey = $row->{$rel['column']} ?? null;

                if ($foreignKey === null) {
                    $row->$propName = null;
                    continue;
                }

                $stmt = $this->pdo->prepare(
                    "SELECT * FROM `{$joinTable}` WHERE `id` = ? LIMIT 1"
                );
                $stmt->execute([$foreignKey]);
                $row->$propName = $stmt->fetch(PDO::FETCH_OBJ) ?: null;
            }
        }

        return $results;
    }
}