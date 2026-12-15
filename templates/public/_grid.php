<?php
/** @var string $kind @var string $slug @var string[] $ids @var string $group @var string $alt */
use Kennel\Media\MediaStore;
?>
<div class="photo-grid">
<?php foreach ($ids as $i => $id): ?>
  <a href="<?= e(MediaStore::url($kind, $slug, $id, 'l')) ?>" data-lightbox="<?= e($group) ?>"><img src="<?= e(MediaStore::url($kind, $slug, $id, 's')) ?>" alt="<?= e($alt) ?> – foto <?= $i + 1 ?>" loading="lazy" decoding="async" width="400" height="267"></a>
<?php endforeach ?>
</div>
