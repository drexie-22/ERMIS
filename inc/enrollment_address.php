<?php
require_once __DIR__.'/../classes/StudentAddress.php';
$addressStudent=$addressStudent ?? get_defined_vars();
$addressCodes=StudentAddress::prefill($addressStudent);
?>
<div class="row enrollment-address" data-saved="<?= htmlspecialchars(json_encode($addressCodes),ENT_QUOTES,'UTF-8') ?>">
<?php foreach (['present'=>'Present Address','permanent'=>'Permanent Address'] as $prefix=>$label): ?>
<div class="form-group col-md-6"><label><?= $label ?> <span class="text-danger">*</span></label>
<?php if ($prefix==='permanent'): ?><div class="form-check mb-2"><input class="form-check-input" type="checkbox" name="same_as_present" id="same_as_present" value="1"><label for="same_as_present" class="form-check-label">Same as Present Address</label></div><?php endif; ?>
<?php foreach (['province'=>'Province / equivalent area','municipality'=>'Municipality / Town / City','barangay'=>'Barangay'] as $part=>$partLabel): $key=$prefix.'_'.$part.'_code'; ?>
<label for="<?= $key ?>" class="small mb-0"><?= $partLabel ?></label><select id="<?= $key ?>" name="<?= $key ?>" class="form-control form-control-sm rounded-0 mb-2" required><option value="">Loading locations...</option></select>
<?php endforeach; ?>
<?php if (!empty($addressStudent[$prefix.'_address'])): ?><small class="text-muted d-block">Previously recorded: <?= htmlspecialchars($addressStudent[$prefix.'_address'],ENT_QUOTES,'UTF-8') ?></small><?php endif; ?>
</div><?php endforeach; ?>
<div class="col-12 address-error text-danger" role="alert"></div></div>
<script src="<?= base_url ?>dist/js/enrollment-address.js"></script>
