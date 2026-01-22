<?php
declare(strict_types=1);

date_default_timezone_set('Asia/Manila');

require_once __DIR__ . '/includes/flights.php';

function minutes_to_label(int $mins): string {
    $h = intdiv($mins, 60);
    $m = $mins % 60;
    if ($h <= 0) return "{$m}m";
    if ($m === 0) return "{$h}h";
    return "{$h}h {$m}m";
}

function status_badge(DateTime $now, DateTime $dep): array {
    // Simple condition:
    // >30 mins before departure = On Time
    // 0-30 mins before = Boarding
    // after departure = Departed
    $diffMins = (int) floor(($dep->getTimestamp() - $now->getTimestamp()) / 60);

    if ($diffMins > 30) return ['On Time', 'badge ok'];
    if ($diffMins >= 0)  return ['Boarding', 'badge warn'];
    return ['Departed', 'badge out'];
}

function departs_in_text(DateTime $now, DateTime $dep): string {
    $mins = (int) floor(($dep->getTimestamp() - $now->getTimestamp()) / 60);
    if ($mins > 0) return "Departs in {$mins} min";
    if ($mins === 0) return "Departs now";
    return "Departed " . abs($mins) . " min ago";
}

function render_flight_card(array $f): void {
    $originTZ = new DateTimeZone($f['originTZ']);
    $destTZ   = new DateTimeZone($f['destTZ']);

    // Departure in origin timezone
    $dep = new DateTime($f['dep'], $originTZ);

    // Arrival: start from departure, add duration, then convert to destination timezone
    $arr = clone $dep;
    $arr->add(new DateInterval('PT' . (int)$f['duration'] . 'M'));
    $arr->setTimezone($destTZ);

    // Duration computed using diff (required)
    $durationInterval = $dep->diff($arr);

    // "Now" based on origin timezone (for status / countdown)
    $now = new DateTime('now', $originTZ);

    [$badgeText, $badgeClass] = status_badge($now, $dep);
    $countdown = departs_in_text($now, $dep);

    // Format date/time (required)
    $depDate = $dep->format('D, M d, Y');
    $depTime = $dep->format('h:i A');
    $arrDate = $arr->format('D, M d, Y');
    $arrTime = $arr->format('h:i A');

    // Show diff result cleanly (still based on computed interval)
    $durLabel = minutes_to_label((int)$f['duration']);
    $diffLabel = $durationInterval->h . "h " . $durationInterval->i . "m"; // from diff()

    $imgPath = "img/" . htmlspecialchars($f['image']);
    $airline = htmlspecialchars($f['airline']);
    $flightNo = htmlspecialchars($f['flightNo']);
    $from = htmlspecialchars($f['origin']);
    $to = htmlspecialchars($f['destination']);
    $fromCode = htmlspecialchars($f['fromCode']);
    $toCode = htmlspecialchars($f['toCode']);
    $originTZLabel = htmlspecialchars($f['originTZ']);
    $destTZLabel   = htmlspecialchars($f['destTZ']);

    echo <<<HTML
    <article class="card">
        <div class="card-img">
            <img src="{$imgPath}" alt="Flight image">
            <div class="pill {$badgeClass}">{$badgeText}</div>
        </div>

        <div class="card-body">
            <div class="top">
                <div>
                    <h3>{$flightNo}</h3>
                    <p class="sub">{$airline}</p>
                </div>
                <div class="countdown">{$countdown}</div>
            </div>

            <div class="route">
                <div class="place">
                    <span class="code">{$fromCode}</span>
                    <span class="city">{$from}</span>
                    <span class="tz">{$originTZLabel}</span>
                </div>

                <div class="arrow">→</div>

                <div class="place">
                    <span class="code">{$toCode}</span>
                    <span class="city">{$to}</span>
                    <span class="tz">{$destTZLabel}</span>
                </div>
            </div>

            <div class="times">
                <div class="timebox">
                    <span class="label">Departure</span>
                    <span class="value">{$depDate}</span>
                    <span class="value strong">{$depTime}</span>
                </div>

                <div class="timebox">
                    <span class="label">Arrival</span>
                    <span class="value">{$arrDate}</span>
                    <span class="value strong">{$arrTime}</span>
                </div>

                <div class="timebox">
                    <span class="label">Duration</span>
                    <span class="value strong">{$durLabel}</span>
                    <span class="value tiny">(diff: {$diffLabel})</span>
                </div>
            </div>
        </div>
    </article>
    HTML;
}

include __DIR__ . '/includes/header.php';
?>

<main class="container">
    <section class="section-head">
        <h2>Domestic Flights (Philippines)</h2>
        <p>All domestic flights use <strong>Asia/Manila</strong> timezone.</p>
    </section>

    <section class="grid">
        <?php foreach ($domesticFlights as $f) render_flight_card($f); ?>
    </section>

    <section class="section-head">
        <h2>International Flights</h2>
        <p>International flights use multiple timezones (Tokyo, Singapore, Dubai, London, Los Angeles).</p>
    </section>

    <section class="grid">
        <?php foreach ($internationalFlights as $f) render_flight_card($f); ?>
    </section>

    <section class="tz-mini">
        <h2>Other Timezones (Current Time)</h2>
        <div class="tz-grid">
            <?php
                $zones = [
                    'Asia/Manila',
                    'Asia/Tokyo',
                    'Asia/Singapore'
                ];
                foreach ($zones as $z) {
                    $tz = new DateTimeZone($z);
                    $now = new DateTime('now', $tz);
                    $label = htmlspecialchars($z);
                    $time = $now->format('D, M d, Y • h:i:s A');
                    echo "<div class='tz-card'><div class='tz-name'>{$label}</div><div class='tz-time'>{$time}</div></div>";
                }
            ?>
        </div>
    </section>
</main>

<?php include __DIR__ . '/includes/footer.php'; ?>
