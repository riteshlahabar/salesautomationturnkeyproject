<?php

namespace Modules\Shared\Sheets;

use Illuminate\Contracts\Auth\Access\Gate;
use Illuminate\Contracts\Auth\Authenticatable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Validator;
use Modules\Shared\Events\SheetImported;
use Modules\Shared\Exceptions\ActionRefused;
use Modules\Shared\Repositories\TextLookup;

/**
 * Imports a whole file or nothing: any wrong row undoes every change.
 */
class ImportSheet
{
    public function __construct(
        private readonly SheetReader $reader,
        private readonly HeadingMap $headings,
        private readonly TextLookup $lookup,
        private readonly Gate $gate,
    ) {}

    public function handle(Authenticatable $user, SheetImport $sheet, string $path, string $fileName): ImportResult
    {
        $rows = $this->reader->read($path, $fileName);

        if (! isset($rows[1])) {
            throw new ImportFailed(['Put the column headings in the first row.']);
        }

        $map = $this->headings->match($sheet, $rows[1]);
        unset($rows[1]);

        if ($rows === []) {
            throw new ImportFailed(['The file has headings but no rows.']);
        }

        return DB::transaction(function () use ($user, $sheet, $rows, $map, $fileName): ImportResult {
            $result = $this->importRows($user, $sheet, $rows, $map);

            event(new SheetImported($sheet->title(), $fileName, $result));

            return $result;
        });
    }

    /**
     * @param  array<int, list<string|null>>  $rows
     * @param  array<int, string>  $map
     */
    private function importRows(Authenticatable $user, SheetImport $sheet, array $rows, array $map): ImportResult
    {
        $result = new ImportResult;
        $errors = [];
        $seen = [];

        foreach ($rows as $number => $row) {
            $cells = [];

            foreach ($map as $position => $key) {
                $cells[$key] = $row[$position] ?? null;
            }

            $identity = mb_strtolower((string) $cells[$sheet->keyColumn()]);
            $messages = isset($seen[$identity]) && $identity !== ''
                ? ["This is the same {$this->heading($sheet)} as row {$seen[$identity]}."]
                : $this->importRow($user, $sheet, $cells, $result);

            $seen[$identity] ??= $number;

            foreach ($messages as $message) {
                $errors[] = "Row {$number}: {$message}";
            }
        }

        if ($errors !== []) {
            throw new ImportFailed($errors);
        }

        return $result;
    }

    /**
     * @param  array<string, string|null>  $cells
     * @return list<string> error messages
     */
    private function importRow(Authenticatable $user, SheetImport $sheet, array $cells, ImportResult $result): array
    {
        $key = $cells[$sheet->keyColumn()];
        $existing = $key === null ? null : $this->lookup->find($sheet->model(), $sheet->keyColumn(), $key);
        $attributes = $sheet->attributes($cells);

        if ($existing !== null && $this->isUnchanged($sheet, $existing, $attributes)) {
            $result->unchanged++;

            return [];
        }

        $gate = $this->gate->forUser($user);

        if ($existing === null ? $gate->denies('create', $sheet->model()) : $gate->denies('update', $existing)) {
            return ['You are not allowed to change this record.'];
        }

        $validator = Validator::make($attributes, $sheet->rules($existing), attributes: $this->names($sheet));

        if ($validator->fails()) {
            return $validator->errors()->all();
        }

        try {
            $sheet->save($existing, $attributes);
        } catch (ActionRefused $refused) {
            return [$refused->getMessage()];
        }

        $existing === null ? $result->created++ : $result->updated++;

        return [];
    }

    /**
     * @param  array<string, mixed>  $attributes
     */
    private function isUnchanged(SheetImport $sheet, Model $existing, array $attributes): bool
    {
        $current = $sheet->attributes(array_map(
            fn (string|int $value): ?string => (string) $value === '' ? null : (string) $value,
            $sheet->row($existing),
        ));

        foreach ($attributes as $key => $value) {
            if (($current[$key] ?? null) !== $value) {
                return false;
            }
        }

        return true;
    }

    /**
     * @return array<string, string>
     */
    private function names(SheetImport $sheet): array
    {
        return array_map(mb_strtolower(...), $sheet->columns());
    }

    private function heading(SheetImport $sheet): string
    {
        return mb_strtolower($sheet->columns()[$sheet->keyColumn()]);
    }
}
