<?php
require_once(__DIR__ . '/../../config.php');
require_once(__DIR__ . '/../../classes/Master.php');

$Master = new Master();
if((int)$_settings->userdata('type') !== 1){
    echo '<div class="alert alert-danger rounded-0">Only the Registrar may manage announcements.</div>';
    return;
}
$id = null;
$title = '';
$content = '';
$category = 'General';
$audience = 'All Users';
$publish_date = '';
$expiration_date = '';
$status = 1;

if(isset($_GET['id'])){
    $id = intval($_GET['id']);
    $qry = $conn->query("SELECT * FROM `announcements` WHERE id = '{$id}'");
    if($qry->num_rows > 0){
        $res = $qry->fetch_assoc();
        $title = $res['title'];
        $content = $res['content'];
        $category = $res['category'];
        $audience = $res['audience'];
        $publish_date = $res['publish_date'];
        $expiration_date = $res['expiration_date'];
        $status = $res['status'];
    }
}
?>
<div class="container-fluid">
    <?php if($id && $res['source_type'] !== null && $res['source_type'] !== ''): ?>
    <div class="alert alert-info rounded-0 py-2 text-sm">
        <i class="fa fa-info-circle"></i>
        This announcement is automatically linked to a <b><?= htmlspecialchars(ucwords(str_replace('_', ' ', $res['source_type']))) ?></b> record.
        Editing it updates the same announcement instead of creating a duplicate.
    </div>
    <?php endif; ?>
    <form action="" id="announcement-form">
        <input type="hidden" name="id" value="<?= $id ?>">
        <div class="form-group">
            <label for="title" class="control-label">Title</label>
            <input type="text" name="title" id="title" class="form-control form-control-border" value="<?= htmlspecialchars($title) ?>" required>
        </div>
        <div class="form-group">
            <label for="content" class="control-label">Content</label>
            <textarea name="content" id="content" rows="8" class="form-control summernote" required><?= htmlspecialchars($content) ?></textarea>
        </div>
        <div class="row">
            <div class="col-lg-6 form-group">
                <label for="category" class="control-label">Category</label>
                <select name="category" id="category" class="form-control form-control-border">
                    <?php foreach($Master->announcement_categories() as $cat): ?>
                    <option value="<?= htmlspecialchars($cat) ?>" <?= $category == $cat ? 'selected' : '' ?>><?= htmlspecialchars($cat) ?></option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div class="col-lg-6 form-group">
                <label for="audience" class="control-label">Audience</label>
                <select name="audience" id="audience" class="form-control form-control-border">
                    <?php foreach($Master->announcement_audiences() as $aud): ?>
                    <option value="<?= htmlspecialchars($aud) ?>" <?= $audience == $aud ? 'selected' : '' ?>><?= htmlspecialchars($aud) ?></option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div class="col-lg-6 form-group">
                <label for="publish_date" class="control-label">Publish Date <small class="text-muted">(optional)</small></label>
                <input type="date" name="publish_date" id="publish_date" class="form-control form-control-border" value="<?= htmlspecialchars($publish_date ?? '') ?>">
            </div>
            <div class="col-lg-6 form-group">
                <label for="expiration_date" class="control-label">Expiration Date <small class="text-muted">(optional)</small></label>
                <input type="date" name="expiration_date" id="expiration_date" class="form-control form-control-border" value="<?= htmlspecialchars($expiration_date ?? '') ?>">
            </div>
        </div>
        <div class="form-group">
            <label for="status" class="control-label">Status</label>
            <select name="status" id="status" class="form-control form-control-border">
                <option value="1" <?= $status == 1 ? 'selected' : '' ?>>Published</option>
                <option value="0" <?= $status == 0 ? 'selected' : '' ?>>Unpublished</option>
            </select>
        </div>
    </form>
</div>
<script>
    $(function(){
        $('#announcement-form').submit(function(e){
            e.preventDefault();
            var _this = $(this);
            start_loader();
            $.ajax({
                url: _base_url_ + "classes/Master.php?f=save_announcement",
                data: new FormData($(this)[0]),
                cache: false,
                contentType: false,
                processData: false,
                method: 'POST',
                type: 'POST',
                dataType: 'json',
                error: err => {
                    console.log(err);
                    alert_toast("An error occurred.", 'error');
                    end_loader();
                },
                success: function(resp){
                    if(typeof resp == 'object' && resp.status == 'success'){
                        location.reload();
                    }else if(!!resp.msg){
                        alert_toast(resp.msg, 'error');
                        end_loader();
                    }else{
                        alert_toast("An error occurred.", 'error');
                        end_loader();
                    }
                }
            });
        });
    });
</script>
