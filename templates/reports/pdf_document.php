<!DOCTYPE html>
<html lang="pl">
<head>
    <meta charset="UTF-8">
    <title><?= $e($title) ?></title>
</head>
<body>
<h1><?= $e($title) ?></h1>
<p><?= $e($subtitle) ?></p>
<p><em><?= $e($disclaimer) ?></em></p>
<table border="1" cellpadding="4" cellspacing="0" width="100%">
    <thead>
    <tr>
        <?php foreach ($headers as $header): ?>
            <th><?= $e((string) $header) ?></th>
        <?php endforeach; ?>
    </tr>
    </thead>
    <tbody>
    <?php foreach ($rows as $row): ?>
        <tr>
            <?php foreach ($row as $cell): ?>
                <td><?= $e((string) $cell) ?></td>
            <?php endforeach; ?>
        </tr>
    <?php endforeach; ?>
    </tbody>
</table>
</body>
</html>