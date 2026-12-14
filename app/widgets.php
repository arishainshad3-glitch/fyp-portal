<?php
declare(strict_types=1);

// A small statistic card with an icon. $tone is sky, green, gold or sand.
function stat_card(string $icon, string $label, string $value, string $tone = 'sky', ?string $href = null): void
{
    $tag = $href !== null ? 'a' : 'div';
    $link = $href !== null ? ' href="' . e($href) . '"' : '';

    echo '<' . $tag . $link . ' class="stat-card tone-' . e($tone) . '">'
        . '<span class="stat-icon"><i class="bi ' . e($icon) . '"></i></span>'
        . '<span><span class="stat-value">' . e($value) . '</span>'
        . '<span class="stat-label">' . e($label) . '</span></span>'
        . '</' . $tag . '>';
}

// A month calendar for this month. $markedDates holds dates like 2026-12-20.
function calendar_widget(array $markedDates): void
{
    $first = new DateTimeImmutable('first day of this month');
    $daysInMonth = (int) $first->format('t');
    $offset = (int) $first->format('N') - 1;
    $today = (new DateTimeImmutable('today'))->format('Y-m-d');
    $marked = array_flip(array_map('strval', $markedDates));

    echo '<div class="cal"><div class="cal-title">' . e($first->format('F Y')) . '</div><div class="cal-grid">';
    foreach (['Mo', 'Tu', 'We', 'Th', 'Fr', 'Sa', 'Su'] as $name) {
        echo '<span class="cal-dow">' . $name . '</span>';
    }
    for ($i = 0; $i < $offset; $i++) {
        echo '<span></span>';
    }
    for ($day = 1; $day <= $daysInMonth; $day++) {
        $date = $first->format('Y-m-') . str_pad((string) $day, 2, '0', STR_PAD_LEFT);
        $class = 'cal-day';
        if ($date === $today) {
            $class .= ' today';
        }
        if (isset($marked[$date])) {
            $class .= ' marked';
        }
        echo '<span class="' . $class . '">' . $day . '</span>';
    }
    echo '</div></div>';
}

function status_label(?string $status): string
{
    return $status === null ? '-' : ucfirst(str_replace('_', ' ', $status));
}

function short_date(?string $value): string
{
    return $value === null ? '-' : (new DateTimeImmutable($value))->format('d M Y, H:i');
}

function first_name(string $name): string
{
    $parts = preg_split('/\s+/', trim($name));
    return $parts !== false && $parts[0] !== '' ? $parts[0] : $name;
}