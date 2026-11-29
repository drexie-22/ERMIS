<?php
require_once(__DIR__.'/../../config.php');
if((int)$_settings->userdata('type')!==1){echo '<div class="alert alert-danger">Access denied.</div>';return;}
$id=(int)($_GET['id']??0);$q=$conn->query("SELECT a.*,CONCAT(u.firstname,' ',u.lastname) author FROM announcements a LEFT JOIN users u ON u.id=a.posted_by WHERE a.id='{$id}' LIMIT 1");$a=$q?$q->fetch_assoc():null;
if(!$a){echo '<div class="alert alert-warning">Announcement not found.</div>';return;}
?>
<article><div class="d-flex justify-content-between align-items-start"><div><span class="badge badge-primary"><?=htmlspecialchars($a['category'])?></span> <span class="badge badge-light border"><?=htmlspecialchars($a['audience'])?></span></div><?php if($a['source_type']):?><span class="badge badge-light border"><i class="fa fa-link"></i> Automatic</span><?php endif;?></div><h4 class="mt-3"><?=htmlspecialchars($a['title'])?></h4><div class="mt-3" style="white-space:pre-wrap"><?=htmlspecialchars($a['content'])?></div><hr><small class="text-muted">Posted by <?=htmlspecialchars($a['author']?:'System')?> · <?=date('M d, Y h:i A',strtotime($a['date_created']))?></small></article>
