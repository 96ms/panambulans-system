<section class="page-section">
    <div class="page-header">
        <h2><?= isset($log['id']) ? 'Edycja karty sprzątania #' . (int) $log['id'] : 'Karta sprzątania pojazdu' ?></h2>
    </div>

    <?php if ($errors !== []): ?>
        <div class="alert alert-error" role="alert">
            <ul>
                <?php foreach ($errors as $error): ?>
                    <li><?= $e($error) ?></li>
                <?php endforeach; ?>
            </ul>
        </div>
    <?php endif; ?>

    <p class="summary-bar">
        <strong>Imię i nazwisko:</strong>
        <?= $e(isset($log['user_name']) ? (string) $log['user_name'] : ($currentUser?->fullName ?? '')) ?>
    </p>

    <div class="panel-card">
        <form class="form-stack" method="post" action="<?= $e(isset($log['id']) ? $url('/cleaning/' . (int) $log['id'] . '/edit') : $url('/cleaning/create')) ?>">
            <?= $csrfField() ?>
            <div class="form-grid">
                <div class="form-field">
                    <label for="ambulance_id">Wybierz pojazd *</label>
                    <select id="ambulance_id" name="ambulance_id" required data-vehicle-select>
                        <option value="">Wybierz pojazd</option>
                        <?php foreach ($ambulances as $a): ?>
                            <option value="<?= (int) $a['id'] ?>" data-reg="<?= $e((string) ($a['registration_number'] ?? '')) ?>" <?= ((int) ($log['ambulance_id'] ?? 0) === (int) $a['id']) ? 'selected' : '' ?>>
                                <?= $e((string) $a['code']) ?><?= ((int) ($a['is_active'] ?? 1) === 0) ? ' (nieaktywny)' : '' ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="form-field">
                    <label for="work_date">Data *</label>
                    <input id="work_date" name="work_date" type="date" value="<?= $e((string) ($log['work_date'] ?? $defaultDate)) ?>" required>
                </div>
                <div class="form-field">
                    <label for="started_at">Godzina rozpoczęcia *</label>
                    <input id="started_at" name="started_at" type="time" value="<?= $e(substr((string) ($log['started_at'] ?? ''), 0, 5)) ?>" required>
                </div>
                <div class="form-field">
                    <label for="ended_at">Godzina zakończenia *</label>
                    <input id="ended_at" name="ended_at" type="time" value="<?= $e(substr((string) ($log['ended_at'] ?? ''), 0, 5)) ?>" required>
                </div>
            </div>
            <label class="check-field">
                <input type="checkbox" name="ends_next_day" value="1" <?= ((int) ($log['ends_next_day'] ?? 0) === 1) ? 'checked' : '' ?>>
                Praca zakończyła się następnego dnia (przejście przez północ)
            </label>

            <?php foreach ($checklist as $group): ?>
                <?php $section = $group['section']; ?>
                <fieldset class="checklist-fieldset">
                    <legend><?= $e((string) $section['name']) ?></legend>
                    <?php if (($section['description'] ?? '') !== ''): ?>
                        <p class="checklist-desc"><?= $e((string) $section['description']) ?></p>
                    <?php endif; ?>
                    <?php foreach ($group['tasks'] as $task): ?>
                        <?php
                            $taskId = (int) $task['id'];
                            $checked = in_array($taskId, $selectedTaskIds, true);
                            $isInactive = ((int) ($task['is_active'] ?? 1)) === 0;
                            $label = ((int) $task['is_periodic'] === 1 ? '<< ' : '') . (string) $task['name'] . ($isInactive ? ' (archiwalna)' : '');
                        ?>
                        <label class="check-field">
                            <input type="checkbox" name="tasks[]" value="<?= $taskId ?>" <?= $checked ? 'checked' : '' ?>>
                            <?= $e($label) ?>
                        </label>
                    <?php endforeach; ?>
                </fieldset>
            <?php endforeach; ?>

            <div class="form-field">
                <label for="notes">Uwagi</label>
                <textarea id="notes" name="notes" rows="4" maxlength="2000" placeholder="Opcjonalne uwagi do wykonanych prac"><?= $e((string) ($log['notes'] ?? '')) ?></textarea>
            </div>
            <div class="form-actions">
                <button class="btn-primary" type="submit">Zapisz kartę sprzątania</button>
                <a class="btn-secondary" href="<?= $e($url('/cleaning')) ?>">Powrót</a>
            </div>
        </form>
    </div>
</section>