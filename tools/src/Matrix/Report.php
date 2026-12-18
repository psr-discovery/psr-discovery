<?php

declare(strict_types=1);

namespace PsrDiscovery\Tools\Matrix;

final readonly class Report
{
    /**
     * @param list<Result> $results
     */
    public function __construct(public array $results) {}

    public function failed(): bool
    {
        return array_any($this->results, static fn(Result $result): bool => Status::Failed === $result->status);
    }

    public function markdown(): string
    {
        $order = array_flip(array_map(static fn(Status $status): string => $status->value, Status::cases()));
        $results = $this->results;
        $all = $this->results;
        usort($results, static fn(Result $a, Result $b): int => $order[$a->status->value] <=> $order[$b->status->value]);
        $count = static fn(Status $status): int => count(array_filter($all, static fn(Result $result): bool => $status === $result->status));
        $rows = array_map(static fn(Result $result): string => "| {$result->cell->id()} | {$result->status->value} | {$result->version} | " . str_replace('|', '\\|', $result->detail) . " |\n", $results);

        return "## Install matrix\n\n"
            . "{$count(Status::Passed)} passed, {$count(Status::Failed)} failed, {$count(Status::Unresolvable)} unresolvable.\n\n"
            . "| Cell | Status | Installed | Detail |\n| --- | --- | --- | --- |\n"
            . implode('', $rows);
    }
}
