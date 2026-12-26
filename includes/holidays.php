<?php
declare(strict_types=1);
/** School holidays: one place decides whether a date is a school day. */

function holiday_on(string $date): ?array {
    return one('SELECT * FROM holidays WHERE starts_on <= ? AND ends_on >= ? ORDER BY kind = "closure" DESC, id LIMIT 1', [$date, $date]);
}
/** @return array<string,array> date => holiday row, for every day in the range that is a holiday */
function holiday_map(string $from, string $to): array {
    $map = [];
    foreach (all('SELECT * FROM holidays WHERE starts_on <= ? AND ends_on >= ? ORDER BY starts_on', [$to, $from]) as $h)
        for ($d = max($h['starts_on'], $from); $d <= min($h['ends_on'], $to); $d = date('Y-m-d', strtotime($d . ' +1 day'))) $map[$d] ??= $h;
    return $map;
}
/** Why a date is not a school day ('' when it is one). */
function closed_reason(string $date): string {
    if (date('N', strtotime($date)) === '7') return 'Sunday';
    $h = holiday_on($date);
    return $h ? $h['name'] : '';
}
function upcoming_holidays(int $limit = 5): array {
    return all('SELECT * FROM holidays WHERE ends_on >= ? ORDER BY starts_on LIMIT ' . (int)$limit, [date('Y-m-d')]);
}
function holiday_range_text(array $h): string {
    return $h['starts_on'] === $h['ends_on'] ? fmt_date($h['starts_on']) : fmt_date($h['starts_on']) . ' to ' . fmt_date($h['ends_on']);
}

/** A month grid (Monday first) with holidays marked. */
function render_month_calendar(int $year, int $month): void {
    $first = sprintf('%04d-%02d-01', $year, $month); $days = (int)date('t', strtotime($first)); $last = sprintf('%04d-%02d-%02d', $year, $month, $days);
    $map = holiday_map($first, $last); $lead = (int)date('N', strtotime($first)) - 1; $today = date('Y-m-d');
    echo '<table class="cal"><thead><tr>';
    foreach (['Mon', 'Tue', 'Wed', 'Thu', 'Fri', 'Sat', 'Sun'] as $w) echo '<th>' . $w . '</th>';
    echo '</tr></thead><tbody><tr>';
    for ($i = 0; $i < $lead; $i++) echo '<td class="pad"></td>';
    for ($d = 1; $d <= $days; $d++) {
        $date = sprintf('%04d-%02d-%02d', $year, $month, $d); $dow = (int)date('N', strtotime($date));
        if ($dow === 1 && $d > 1) echo '</tr><tr>';
        $h = $map[$date] ?? null; $cls = ($h ? 'hol ' : '') . ($dow === 7 ? 'sun ' : '') . ($date === $today ? 'today' : '');
        echo '<td class="' . trim($cls) . '"><b>' . $d . '</b>' . ($h ? '<small>' . e($h['name']) . '</small>' : ($dow === 7 ? '<small>Closed</small>' : '')) . '</td>';
    }
    for ($i = ($lead + $days) % 7; $i && $i < 7; $i++) echo '<td class="pad"></td>';
    echo '</tr></tbody></table>';
}
const CALENDAR_CSS = '.cal{width:100%;border-collapse:separate;border-spacing:4px;table-layout:fixed}.cal th{font-size:.8rem;color:#4a5680;font-weight:600;padding:4px}.cal td{height:74px;vertical-align:top;padding:6px 8px;background:#fff;border:1px solid #d9e1f5;border-radius:10px;overflow:hidden}.cal td b{display:block}.cal td small{display:block;font-size:.72rem;line-height:1.25;margin-top:2px}.cal td.hol{background:#fff1c2;border-color:#f0cf73;color:#5c4000}.cal td.sun{background:#f1f3fa;color:#6b7596}.cal td.today{outline:2px solid #2f4bff}.cal td.pad{background:transparent;border:0}@media(max-width:640px){.cal td{height:58px;padding:4px}.cal td small{display:none}}';
