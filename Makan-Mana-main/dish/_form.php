<?php
/*
 * dish/_form.php - the dish form, shared by create.php and edit.php.
 * ------------------------------------------------------------------
 * The page sets these variables before:  require __DIR__ . '/_form.php';
 *   $errors       field => message from dish_validate_form()
 *   $dish         the saved dish row when editing, or [] when creating
 *   $submitLabel  text on the save button
 *   $cancelUrl    where "Cancel" goes
 * old('x', default) refills a field with what the user typed after a failed submit.
 */
$photoPath = $dish['photo_path'] ?? null;
?>
<form method="post" enctype="multipart/form-data" class="stack" novalidate>
    <?= csrf_field() ?>

    <?php if (isset($errors['form'])): ?>
        <div class="flash flash--error" role="alert"><?= e($errors['form']) ?></div>
    <?php endif; ?>

    <div class="field">
        <label for="dish_name">Dish name</label>
        <input class="input" id="dish_name" name="dish_name" maxlength="<?= DISH_NAME_MAX ?>" required
               value="<?= old('dish_name', $dish['dish_name'] ?? '') ?>" placeholder="e.g. Nasi Lemak Ayam Goreng">
        <?= field_error($errors, 'dish_name') ?>
    </div>

    <div class="field">
        <label for="price">Price (RM)</label>
        <!-- type="text" + inputmode so the browser does not round our 2-decimal price; PHP checks it. -->
        <input class="input" id="price" name="price" inputmode="decimal" required
               value="<?= old('price', $dish['price'] ?? '') ?>" placeholder="e.g. 8.50">
        <?= field_error($errors, 'price') ?>
    </div>

    <div class="field">
        <label for="description">Description <span class="muted">(optional)</span></label>
        <textarea class="input" id="description" name="description" maxlength="<?= DISH_DESC_MAX ?>"
                  placeholder="What makes it special?"><?= old('description', $dish['description'] ?? '') ?></textarea>
        <?= field_error($errors, 'description') ?>
    </div>

    <div class="field">
        <label for="photo">Photo <span class="muted">(optional, JPG/PNG/WEBP, max 2 MB)</span></label>
        <?php if ($photoPath): ?>
            <img class="dish-form__preview" src="<?= e(url($photoPath)) ?>" alt="Current photo">
            <label class="dish-form__remove">
                <input type="checkbox" name="remove_photo" value="1"> Remove current photo
            </label>
        <?php endif; ?>
        <input class="input" type="file" id="photo" name="photo" accept="image/jpeg,image/png,image/webp">
        <?= field_error($errors, 'photo') ?>
    </div>

    <div class="button-row">
        <a class="btn btn--secondary" href="<?= e(url($cancelUrl)) ?>">Cancel</a>
        <button type="submit" class="btn btn--accent"><?= e($submitLabel) ?></button>
    </div>
</form>
