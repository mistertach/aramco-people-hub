<?php

declare(strict_types=1);

$dataFile = __DIR__ . '/data/league.json';

$league = [
    'groups' => [
        1 => [
            'slot' => '5pm',
            'courts' => '2 and 3',
            'players' => [
                ['id' => 1, 'name' => 'Jose Santos'],
                ['id' => 2, 'name' => 'Barry Lawrence'],
                ['id' => 3, 'name' => 'Seungjun Oh'],
                ['id' => 4, 'name' => 'Steven he'],
            ],
        ],
        2 => [
            'slot' => '5pm',
            'courts' => '4 and 5',
            'players' => [
                ['id' => 5, 'name' => 'PRADEEP SRIDHARAN'],
                ['id' => 6, 'name' => 'Kennedy Botty'],
                ['id' => 7, 'name' => 'Mohammed Medallah'],
                ['id' => 8, 'name' => 'Syed Haider'],
            ],
        ],
        3 => [
            'slot' => '5pm',
            'courts' => '7 and 8',
            'players' => [
                ['id' => 9, 'name' => 'Abul  Fahimuddin'],
                ['id' => 10, 'name' => 'Victor Dolgov'],
                ['id' => 11, 'name' => 'Osama Tuwayrib'],
                ['id' => 12, 'name' => 'Steve Paglieri'],
            ],
        ],
        4 => [
            'slot' => '7pm',
            'courts' => '2 and 3',
            'players' => [
                ['id' => 13, 'name' => 'Daniel Bejarano'],
                ['id' => 14, 'name' => 'Helder Martins'],
                ['id' => 15, 'name' => 'Alastair Earles'],
                ['id' => 16, 'name' => 'Thuy Blakey'],
            ],
        ],
        5 => [
            'slot' => '7pm',
            'courts' => '4 and 5',
            'players' => [
                ['id' => 17, 'name' => 'Sandi Paglieri'],
                ['id' => 18, 'name' => 'Naveen Shakir'],
                ['id' => 19, 'name' => 'Mohammed Rashed'],
                ['id' => 20, 'name' => 'Mikhail Konfektov'],
            ],
        ],
        6 => [
            'slot' => '7pm',
            'courts' => '7 and 8',
            'players' => [
                ['id' => 21, 'name' => 'Abhishek chourasia'],
                ['id' => 22, 'name' => 'Seham Boulaiyan'],
                ['id' => 23, 'name' => 'Vikas Sahu'],
                ['id' => 24, 'name' => 'Mohammed Sharedah'],
            ],
        ],
    ],
];

function readData(string $dataFile): array
{
    if (!file_exists($dataFile)) {
        return ['sub_requests' => [], 'results' => []];
    }

    $json = file_get_contents($dataFile);
    $decoded = json_decode($json ?: '', true);

    if (!is_array($decoded)) {
        return ['sub_requests' => [], 'results' => []];
    }

    $decoded['sub_requests'] ??= [];
    $decoded['results'] ??= [];

    return $decoded;
}

function saveData(string $dataFile, array $data): void
{
    file_put_contents($dataFile, json_encode($data, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE), LOCK_EX);
}

function playerMap(array $groups): array
{
    $map = [];
    foreach ($groups as $group) {
        foreach ($group['players'] as $player) {
            $map[$player['id']] = $player;
        }
    }
    return $map;
}

function standingsTemplate(array $players): array
{
    $template = [];
    foreach ($players as $player) {
        $template[$player['id']] = [
            'id' => $player['id'],
            'name' => $player['name'],
            'played' => 0,
            'wins' => 0,
            'losses' => 0,
            'points' => 0,
            'games_for' => 0,
            'games_against' => 0,
        ];
    }
    return $template;
}

function rankPlayers(array $standingRows): array
{
    usort($standingRows, static function (array $a, array $b): int {
        $cmp = $b['points'] <=> $a['points'];
        if ($cmp !== 0) return $cmp;
        $cmp = ($b['games_for'] - $b['games_against']) <=> ($a['games_for'] - $a['games_against']);
        if ($cmp !== 0) return $cmp;
        $cmp = $b['games_for'] <=> $a['games_for'];
        if ($cmp !== 0) return $cmp;
        return $a['id'] <=> $b['id'];
    });

    return $standingRows;
}

function weekPairings(array $groupPlayers, int $week, array $standingRows): array
{
    $ids = array_column($groupPlayers, 'id');
    if ($week === 1) {
        return [[$ids[0], $ids[3]], [$ids[1], $ids[2]]];
    }

    $rankedIds = array_column(rankPlayers($standingRows), 'id');
    if (count($rankedIds) < 4) {
        return [[$ids[0], $ids[3]], [$ids[1], $ids[2]]];
    }

    return match ($week) {
        2 => [[$rankedIds[0], $rankedIds[1]], [$rankedIds[2], $rankedIds[3]]],
        3 => [[$rankedIds[0], $rankedIds[2]], [$rankedIds[1], $rankedIds[3]]],
        4 => [[$rankedIds[0], $rankedIds[1]], [$rankedIds[2], $rankedIds[3]]],
        default => [[$ids[0], $ids[3]], [$ids[1], $ids[2]]],
    };
}

function applyMatchToStandings(array &$table, int $playerA, int $playerB, int $scoreA, int $scoreB): void
{
    $table[$playerA]['played']++;
    $table[$playerB]['played']++;
    $table[$playerA]['games_for'] += $scoreA;
    $table[$playerA]['games_against'] += $scoreB;
    $table[$playerB]['games_for'] += $scoreB;
    $table[$playerB]['games_against'] += $scoreA;

    if ($scoreA > $scoreB) {
        $table[$playerA]['wins']++;
        $table[$playerA]['points'] += 3;
        $table[$playerB]['losses']++;
    } elseif ($scoreB > $scoreA) {
        $table[$playerB]['wins']++;
        $table[$playerB]['points'] += 3;
        $table[$playerA]['losses']++;
    } else {
        $table[$playerA]['points'] += 1;
        $table[$playerB]['points'] += 1;
    }
}

function standingsBeforeWeek(array $groupPlayers, array $results, int $groupNumber, int $week): array
{
    $table = standingsTemplate($groupPlayers);
    for ($w = 1; $w < $week; $w++) {
        for ($m = 1; $m <= 2; $m++) {
            $key = "w{$w}_g{$groupNumber}_m{$m}";
            if (!isset($results[$key])) {
                continue;
            }
            $result = $results[$key];
            applyMatchToStandings(
                $table,
                (int) $result['player_a_id'],
                (int) $result['player_b_id'],
                (int) $result['score_a'],
                (int) $result['score_b']
            );
        }
    }

    return $table;
}

function fullStandings(array $groupPlayers, array $results, int $groupNumber): array
{
    $table = standingsTemplate($groupPlayers);
    for ($w = 1; $w <= 4; $w++) {
        for ($m = 1; $m <= 2; $m++) {
            $key = "w{$w}_g{$groupNumber}_m{$m}";
            if (!isset($results[$key])) continue;
            $result = $results[$key];
            applyMatchToStandings(
                $table,
                (int) $result['player_a_id'],
                (int) $result['player_b_id'],
                (int) $result['score_a'],
                (int) $result['score_b']
            );
        }
    }
    return rankPlayers(array_values($table));
}

$store = readData($dataFile);
$results = $store['results'];
$subRequests = $store['sub_requests'];
$message = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = $_POST['action'] ?? '';

    if ($action === 'save_score') {
        $week = max(1, min(4, (int) ($_POST['week'] ?? 1)));
        $groupNumber = max(1, min(6, (int) ($_POST['group'] ?? 1)));
        $match = max(1, min(2, (int) ($_POST['match'] ?? 1)));
        $playerA = (int) ($_POST['player_a_id'] ?? 0);
        $playerB = (int) ($_POST['player_b_id'] ?? 0);
        $scoreA = max(0, (int) ($_POST['score_a'] ?? 0));
        $scoreB = max(0, (int) ($_POST['score_b'] ?? 0));

        if ($playerA > 0 && $playerB > 0 && $playerA !== $playerB) {
            $key = "w{$week}_g{$groupNumber}_m{$match}";
            $store['results'][$key] = [
                'player_a_id' => $playerA,
                'player_b_id' => $playerB,
                'score_a' => $scoreA,
                'score_b' => $scoreB,
                'updated_at' => date('c'),
            ];
            saveData($dataFile, $store);
            $message = "Saved score for Week {$week}, Group {$groupNumber}, Match {$match}.";
        }
    }

    if ($action === 'request_sub') {
        $week = max(1, min(4, (int) ($_POST['week'] ?? 1)));
        $playerId = (int) ($_POST['player_id'] ?? 0);
        $note = trim((string) ($_POST['note'] ?? ''));

        if ($playerId > 0) {
            $store['sub_requests'][] = [
                'week' => $week,
                'player_id' => $playerId,
                'note' => $note,
                'status' => 'Open',
                'created_at' => date('Y-m-d H:i'),
            ];
            saveData($dataFile, $store);
            $message = "Substitute request posted for week {$week}.";
        }
    }

    $results = $store['results'];
    $subRequests = $store['sub_requests'];
}

$players = playerMap($league['groups']);
?>
<!doctype html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Tennis Singles League (4 Weeks)</title>
    <style>
        body { font-family: Arial, sans-serif; margin: 24px; background: #f5f7fb; color: #222; }
        h1, h2, h3 { margin: 0 0 10px; }
        .card { background: #fff; border: 1px solid #d5d9e2; border-radius: 10px; padding: 16px; margin-bottom: 16px; }
        .grid { display: grid; gap: 12px; grid-template-columns: repeat(auto-fit, minmax(220px, 1fr)); }
        table { width: 100%; border-collapse: collapse; margin-top: 10px; }
        th, td { border: 1px solid #dce1ec; padding: 8px; text-align: left; font-size: 14px; }
        th { background: #eef2fb; }
        .small { color: #5d6477; font-size: 13px; }
        .success { background: #e7f8ea; border: 1px solid #b9ebc1; padding: 10px; margin-bottom: 14px; border-radius: 8px; }
        input, select, button, textarea { width: 100%; padding: 8px; margin-top: 4px; border: 1px solid #cdd4e0; border-radius: 6px; box-sizing: border-box; }
        button { background: #1f6feb; color: #fff; border: none; cursor: pointer; font-weight: 600; }
        button:hover { opacity: 0.92; }
    </style>
</head>
<body>
<h1>4-Week Tennis Singles League</h1>
<p class="small">Simple PHP + JSON tracker. Enter scores and sub requests from one page.</p>

<?php if ($message !== ''): ?>
    <div class="success"><?= htmlspecialchars($message) ?></div>
<?php endif; ?>

<div class="card">
    <h2>Enter Match Score</h2>
    <form method="post" class="grid">
        <input type="hidden" name="action" value="save_score">
        <label>Week
            <select name="week">
                <?php for ($w = 1; $w <= 4; $w++): ?>
                    <option value="<?= $w ?>">Week <?= $w ?></option>
                <?php endfor; ?>
            </select>
        </label>
        <label>Group
            <select name="group">
                <?php for ($g = 1; $g <= 6; $g++): ?>
                    <option value="<?= $g ?>">Group <?= $g ?></option>
                <?php endfor; ?>
            </select>
        </label>
        <label>Match Number
            <select name="match">
                <option value="1">Match 1</option>
                <option value="2">Match 2</option>
            </select>
        </label>
        <label>Player A ID
            <input type="number" min="1" max="24" name="player_a_id" required>
        </label>
        <label>Player B ID
            <input type="number" min="1" max="24" name="player_b_id" required>
        </label>
        <label>Score A (games)
            <input type="number" min="0" name="score_a" required>
        </label>
        <label>Score B (games)
            <input type="number" min="0" name="score_b" required>
        </label>
        <div style="align-self:end"><button type="submit">Save Score</button></div>
    </form>
</div>

<div class="card">
    <h2>Need a Substitute</h2>
    <form method="post" class="grid">
        <input type="hidden" name="action" value="request_sub">
        <label>Week
            <select name="week">
                <?php for ($w = 1; $w <= 4; $w++): ?>
                    <option value="<?= $w ?>">Week <?= $w ?></option>
                <?php endfor; ?>
            </select>
        </label>
        <label>Player ID
            <input type="number" min="1" max="24" name="player_id" required>
        </label>
        <label style="grid-column: 1 / -1;">Note
            <textarea name="note" rows="2" placeholder="e.g. unavailable due to travel"></textarea>
        </label>
        <div style="align-self:end"><button type="submit">Post Sub Request</button></div>
    </form>
</div>

<?php for ($g = 1; $g <= 6; $g++): ?>
    <?php
    $group = $league['groups'][$g];
    $groupPlayers = $group['players'];
    $standings = fullStandings($groupPlayers, $results, $g);
    ?>
    <div class="card">
        <h2>Group <?= $g ?> (<?= htmlspecialchars($group['slot']) ?> • Courts <?= htmlspecialchars($group['courts']) ?>)</h2>

        <h3>Fixtures</h3>
        <table>
            <thead>
            <tr><th>Week</th><th>Match</th><th>Players</th><th>Score</th></tr>
            </thead>
            <tbody>
            <?php for ($week = 1; $week <= 4; $week++): ?>
                <?php
                $snapshot = standingsBeforeWeek($groupPlayers, $results, $g, $week);
                $pairs = weekPairings($groupPlayers, $week, array_values($snapshot));
                foreach ($pairs as $idx => $pair):
                    $key = "w{$week}_g{$g}_m" . ($idx + 1);
                    $result = $results[$key] ?? null;
                    $left = $players[$pair[0]]['name'] . ' (#' . $pair[0] . ')';
                    $right = $players[$pair[1]]['name'] . ' (#' . $pair[1] . ')';
                    $scoreText = $result ? ((int)$result['score_a'] . ' - ' . (int)$result['score_b']) : '—';
                    ?>
                    <tr>
                        <td>Week <?= $week ?></td>
                        <td><?= $idx + 1 ?></td>
                        <td><?= htmlspecialchars($left) ?> vs <?= htmlspecialchars($right) ?></td>
                        <td><?= htmlspecialchars($scoreText) ?></td>
                    </tr>
                <?php endforeach; ?>
            <?php endfor; ?>
            </tbody>
        </table>

        <h3 style="margin-top:14px;">Standings</h3>
        <table>
            <thead>
            <tr><th>Rank</th><th>Player</th><th>P</th><th>W</th><th>L</th><th>Points</th><th>GF</th><th>GA</th></tr>
            </thead>
            <tbody>
            <?php foreach ($standings as $i => $row): ?>
                <tr>
                    <td><?= $i + 1 ?></td>
                    <td><?= htmlspecialchars($row['name']) ?> (#<?= $row['id'] ?>)</td>
                    <td><?= $row['played'] ?></td>
                    <td><?= $row['wins'] ?></td>
                    <td><?= $row['losses'] ?></td>
                    <td><?= $row['points'] ?></td>
                    <td><?= $row['games_for'] ?></td>
                    <td><?= $row['games_against'] ?></td>
                </tr>
            <?php endforeach; ?>
            </tbody>
        </table>
    </div>
<?php endfor; ?>

<div class="card">
    <h2>Substitute Requests</h2>
    <table>
        <thead>
        <tr><th>Week</th><th>Player</th><th>Note</th><th>Status</th><th>Created</th></tr>
        </thead>
        <tbody>
        <?php if (count($subRequests) === 0): ?>
            <tr><td colspan="5">No requests yet.</td></tr>
        <?php else: ?>
            <?php foreach (array_reverse($subRequests) as $req): ?>
                <?php $p = $players[$req['player_id']] ?? ['name' => 'Unknown']; ?>
                <tr>
                    <td><?= (int) $req['week'] ?></td>
                    <td><?= htmlspecialchars($p['name']) ?> (#<?= (int) $req['player_id'] ?>)</td>
                    <td><?= htmlspecialchars($req['note']) ?></td>
                    <td><?= htmlspecialchars($req['status']) ?></td>
                    <td><?= htmlspecialchars($req['created_at']) ?></td>
                </tr>
            <?php endforeach; ?>
        <?php endif; ?>
        </tbody>
    </table>
</div>

</body>
</html>
