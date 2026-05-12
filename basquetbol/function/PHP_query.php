<?php if (!empty($errors)) { ?>
<div class="alert alert-danger" role="alert">
    <button class="btn-close" data-close="alert" data-bs-dismiss="alert"></button>
    <strong>Error!</strong>
    <?php
        foreach ($errors as $error) {
            echo htmlspecialchars($error) . "<br>";
        }
    ?>
</div>
<?php } ?>

<?php if (!empty($aviso)) { ?>
<div class="alert alert-warning" role="alert">
    <button class="btn-close" data-close="alert" data-bs-dismiss="alert"></button>
    <strong>Aviso!</strong>
    <?php
        foreach ($aviso as $avi) {
            echo htmlspecialchars($avi) . "<br>";
        }
    ?>
</div>
<?php } ?>

<?php if (!empty($messages)) { ?>
<div class="alert alert-success" role="alert">
    <button class="btn-close" data-close="alert" data-bs-dismiss="alert"></button>
    <strong>¡Bien Hecho! </strong>
    <?php
        foreach ($messages as $sms) {
            echo htmlspecialchars($sms) . "<br>";
        }
    ?>
</div>
<?php } ?>