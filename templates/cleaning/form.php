<section>
    <h2><?= isset($log['id']) ? 'Edycja karty sprzątania #' . (int) $log['id'] : 'Karta sprzątania pojazdu' ?></h2>
    <?php if ($errors !== []): ?>
        <ul>
            <?php foreach ($errors as $error): ?>
                <li><?= $e($error) ?></li>
            <?php endforeach; ?>
        </ul>
    <?php endif; ?>

    <p>
        <strong>Imię i nazwisko:</strong>
        <?= $e(isset($log['user_name']) ? (string) $log['user_name'] : ($currentUser?->fullName ?? '')) ?>
    </p>

    <form method="post" action="<?= $e(isset($log['id']) ? $url('/cleaning/' . (int) $log['id'] . '/edit') : $url('/cleaning/create')) ?>">
        <?= $csrfField() ?>
        <p>
            <label for="ambulance_id">Wybierz pojazd *</label><br>
            <select id="ambulance_id" name="ambulance_id" required>
                <option value="">-- WYBIERZ POJAZD --</option>
                <?php foreach ($ambulances as $a): ?>
                    <option value="<?= (int) $a['id'] ?>" <?= ((int) ($log['ambulance_id'] ?? 0) === (int) $a['id']) ? 'selected' : '' ?>>
                        <?= $e((string) $a['code']) ?><?= ((int) ($a['is_active'] ?? 1) === 0) ? ' (nieaktywny)' : '' ?>
                    </option>
                <?php endforeach; ?>
            </select>
        </p>
        <p>
            <label for="work_date">Data *</label><br>
            <input id="work_date" name="work_date" type="date" value="<?= $e((string) ($log['work_date'] ?? $defaultDate)) ?>" required>
        </p>
        <p>
            <label for="started_at">Godzina rozpoczęcia *</label><br>
            <input id="started_at" name="started_at" type="time" value="<?= $e(substr((string) ($log['started_at'] ?? ''), 0, 5)) ?>" required>
        </p>
        <p>
            <label for="ended_at">Godzina zakończenia *</label><br>
            <input id="ended_at" name="ended_at" type="time" value="<?= $e(substr((string) ($log['ended_at'] ?? ''), 0, 5)) ?>" required>
        </p>
        <p>
            <label>
                <input type="checkbox" name="ends_next_day" value="1" <?= ((int) ($log['ends_next_day'] ?? 0) === 1) ? 'checked' : '' ?>>
                Praca zakończyła się następnego dnia (przejście przez północ)
            </label>
        </p>

        <?php foreach ($checklist as $group): ?>
            <?php $section = $group['section']; ?>
            <fieldset>
                <legend><?= $e((string) $section['name']) ?></legend>
                <?php if (($section['description'] ?? '') !== ''): ?>
                    <p><?= $e((string) $section['description']) ?></p>
                <?php endif; ?>
                <?php foreach ($group['tasks'] as $task): ?>
                    <?php
                        $taskId = (int) $task['id'];
                        $checked = in_array($taskId, $selectedTaskIds, true);
                        $isInactive = ((int) ($task['is_active'] ?? 1)) === 0;
                        $label = ((int) $task['is_periodic'] === 1 ? '<< ' : '') . (string) $task['name'] . ($isInactive ? ' (archiwalna)' : '');
                    ?>
                    <p>
                        <label>
                            <input type="checkbox" name="tasks[]" value="<?= $taskId ?>" <?= $checked ? 'checked' : '' ?>>
                            <?= $e($label) ?>
                        </label>
                    </p>
                <?php endforeach; ?>
            </fieldset>
        <?php endforeach; ?>

        <p>
            <label for="notes">Uwagi</label><br>
            <textarea id="notes" name="notes" rows="4" maxlength="2000"><?= $e((string) ($log['notes'] ?? '')) ?></textarea>
        </p>
        <p>
            <button type="submit">Zapisz kartę sprzątania</button>
            <a href="<?= $e($url('/cleaning')) ?>">Powrót</a>
        </p>
    </form>
</section>