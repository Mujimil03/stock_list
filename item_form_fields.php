<div class="form-grid">
    <div class="field">
        <label for="category">Category <span>*</span></label>
        <select id="category" name="category" required>
            <option value="">Choose a category</option>
            <?php foreach ($categories as $category): ?><option value="<?= e($category) ?>" <?= ($item['category'] ?? '') === $category ? 'selected' : '' ?>><?= e($category) ?></option><?php endforeach; ?>
            <option value="__new_category__" <?= !empty($item['custom_category']) ? 'selected' : '' ?>>＋ Add a new category</option>
        </select>
        <input id="custom-category" name="custom_category" type="text" maxlength="120" value="<?= e($item['custom_category'] ?? '') ?>" placeholder="Enter new category" <?= empty($item['custom_category']) ? 'hidden' : '' ?>>
        <?php if (isset($errors['category'])): ?><small class="field-error"><?= e($errors['category']) ?></small><?php endif; ?>
    </div>
    <div class="field"><label for="item_name">Item name <span>*</span></label><input id="item_name" name="item_name" type="text" maxlength="120" required value="<?= e($item['item_name'] ?? '') ?>" placeholder="e.g. Groundnut Oil"><?php if (isset($errors['item_name'])): ?><small class="field-error"><?= e($errors['item_name']) ?></small><?php endif; ?></div>
    <div class="field"><label for="quantity">Quantity <span>*</span></label><input id="quantity" name="quantity" type="number" min="0" step="1" required value="<?= e((string) ($item['quantity'] ?? '')) ?>" placeholder="0"><?php if (isset($errors['quantity'])): ?><small class="field-error"><?= e($errors['quantity']) ?></small><?php endif; ?></div>
    <div class="field"><label for="unit">Unit <span>*</span></label><input id="unit" name="unit" type="text" maxlength="120" required value="<?= e($item['unit'] ?? '') ?>" placeholder="e.g. 1 Ltr"><?php if (isset($errors['unit'])): ?><small class="field-error"><?= e($errors['unit']) ?></small><?php endif; ?></div>
</div>
<p class="required-note"><span>*</span> Required fields</p>
