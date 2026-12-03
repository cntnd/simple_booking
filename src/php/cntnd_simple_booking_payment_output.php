<?php
// cntnd_booking_output

// assert framework initialization
defined('CON_FRAMEWORK') || die('Illegal call: Missing framework initialization - request aborted.');

// editmode and more
$editmode = cRegistry::isBackendEditMode();

// input/vars
$booking_title = "CMS_VALUE[22]";
$booking_label = "CMS_VALUE[50]";
$daterange = "CMS_VALUE[1]";
$config_reset = "CMS_VALUE[2]";
$mailto = "CMS_VALUE[3]";
$subject_default = "CMS_VALUE[4]";
$subject_declined = "CMS_VALUE[5]";
$subject_reserved = "CMS_VALUE[6]";
$subject = array(
    'booking_title' => $booking_title,
    'default' => $subject_default,
    'declined' => $subject_declined,
    'reserved' => $subject_reserved);
$recurrent = (bool)"CMS_VALUE[7]";
$one_click = (bool)"CMS_VALUE[8]";
$show_daterange = "CMS_VALUE[9]";
$show_past = (bool)"CMS_VALUE[20]";
$show_past_admin = (bool)"CMS_VALUE[21]";
if (empty($booking_title)) {
    $booking_title = "booking";
}

$blocked_days[1] = (empty("CMS_VALUE[11]")) ? false : true;
$blocked_days[2] = (empty("CMS_VALUE[12]")) ? false : true;
$blocked_days[3] = (empty("CMS_VALUE[13]")) ? false : true;
$blocked_days[4] = (empty("CMS_VALUE[14]")) ? false : true;
$blocked_days[5] = (empty("CMS_VALUE[15]")) ? false : true;
$blocked_days[6] = (empty("CMS_VALUE[16]")) ? false : true;
$blocked_days[0] = (empty("CMS_VALUE[10]")) ? false : true;

$interval = (bool)"CMS_VALUE[30]";
$interval_slots = "CMS_VALUE[31]";
$timerange_from = "CMS_VALUE[32]";
$timerange_to = "CMS_VALUE[33]";

$email_copy_default = (bool)"CMS_VALUE[40]";
$email_copy_reserved = (bool)"CMS_VALUE[41]";
$email_copy_declined = (bool)"CMS_VALUE[42]";
$email_copy_mailto = "CMS_VALUE[43]";
if (empty($email_copy_mailto)) {
    $email_copy_mailto = $mailto;
}
$email_copy = array(
    'default' => $email_copy_default,
    'reserved' => $email_copy_reserved,
    'declined' => $email_copy_declined,
    'mailto' => $email_copy_mailto);

$bootstrap_fallback = true;

// includes
cInclude('module', 'includes/class.datetime.php');
cInclude('module', 'includes/class.cntnd_simple_booking.php');

// other/vars
$smarty = cSmartyFrontend::getInstance();
$simple_booking = new CntndSimpleBooking($booking_label, $daterange, $config_reset, $mailto, $email_copy, $subject, $blocked_days, $one_click, $show_daterange, $show_past, $lang, $client, $idart);

if ($editmode) {
    cInclude('module', 'includes/script.cntnd_core_output.php');
    echo "\n<script>\n$(document).ready(function() {\n";
    echo "const prices = " . $simple_booking->priceConfigJson() . ";\n";
    cInclude('module', 'includes/script.cntnd_simple_booking_output.php');
    echo "\n});\n</script>\n";
    if ($bootstrap_fallback) {
        cInclude('module', 'includes/style.cntnd_simple_booking_output-fallback.php');
    }
    cInclude('module', 'includes/style.cntnd_simple_booking_output.php');
} else {
    echo "\n<script>\n$(document).ready(function() {\n";
    echo "const prices = " . $simple_booking->priceCartJson() . ";\n";
    cInclude('module', 'includes/script.cntnd_simple_booking_cart_output.php');
    echo "\n});\n</script>\n";
}

// interval
if ($interval && $editmode) {
    $simple_booking->interval($interval_slots, $timerange_from, $timerange_to);
}

$has_config = $simple_booking->hasConfig();

if (empty($daterange) or !$has_config) {
    echo '<div class="cntnd_alert cntnd_alert-primary">';
    if ($editmode) {
        echo mi18n("NO_CONFIG");
    } else {
        echo mi18n("NO_BOOKING");
    }
    echo '</div>';
}

if ($editmode) {
    // ADMIN
    if ($_POST) {
        if ($_POST["cntnd_booking-order"] == "save") {
            $order_error = !$simple_booking->order($_POST['cntnd_booking-admin-order'], $idart, $booking_label);
        } else if ($_POST["cntnd_booking-config"] == "save") {
            $simple_booking->saveConfig($_POST);
        } else if ($_POST["cntnd_booking-payrexx_price_name"] == "save") {
            $simple_booking->savePaymentName($_POST);
            $is_payment = true;
        } else if ($_POST["cntnd_booking-payrexx_price_config"] == "save") {
            $simple_booking->savePaymentConfig($_POST);
            $is_payment = true;
        } else {
            if (CntndSimpleBooking::validateUpdate($_POST)) {
                $admin_success = $simple_booking->update($_POST);
            } else {
                $admin_error = true;
            }
        }
    }

    echo '<div class="content_box cntnd_simple-booking"><label class="content_type_label">' . mi18n("MODULE") . '</label>';
    echo '<div class="cntnd_alert cntnd_alert-primary">' . mi18n("ADMIN_MODE") . '</div>';
    if ($admin_success) {
        echo '<hr />';
        echo '<div class="cntnd_alert cntnd_alert-primary">' . mi18n("ADMIN_SUCCESS") . '</div>';
        echo '<script>' . "\n";
        echo '$(document).ready(function (){' . "\n";
        echo '  $("html, body").animate({' . "\n";
        echo '    scrollTop: $("[data-resid=' . (int)$_POST['resid'] . ']").offset().top' . "\n";
        echo '  }, 100);' . "\n";
        echo '});' . "\n";
        echo '</script>' . "\n";
    }
    if ($admin_error) {
        echo '<hr />';
        echo '<div class="cntnd_alert cntnd_alert-danger">' . mi18n("ADMIN_FAILURE") . '</div>';
    }
    if ($order_error) {
        echo '<hr />';
        echo '<div class="cntnd_alert cntnd_alert-danger">' . mi18n("ADMIN_ORDER_FAILURE") . '</div>';
    }

    // TABS

    echo '<ul class="tabs" id="simple_booking_admin" role="tablist">';
    echo '<li class="tabs__tab ' . (($has_config || $interval) && !$is_payment ? "active" : "") . '" data-toggle="tabs" data-target="simple_booking_admin-content">Admin</li>';
    echo '<li class="tabs__tab" data-toggle="tabs" data-target="simple_booking_order">Buchung</li>';
    // todo check
    if (!$interval) {
        echo '<li class="tabs__tab ' . (!$has_config ? "active" : "") . '" data-toggle="tabs" data-target="simple_booking_config_content">Konfiguration</li>';
    }
    echo '<li class="tabs__tab" data-toggle="tabs" data-target="simple_booking_payment_content">Transaktionen</li>';
    echo '<li class="tabs__tab ' . ($is_payment ? "active" : "") . '" data-toggle="tabs" data-target="simple_booking_payment_config_content">Payrexx Konfiguration</li>';
    echo '</ul>';

    // CONTENT
    echo '<div class="tabs__content">';
    // CONTENT: ADMIN
    echo '<div  id="simple_booking_admin-content" class="tabs__content--pane ' . (($has_config || $interval) && !$is_payment ? "active" : "") . '">';

    echo '<div class="d-flex pt-2">';

    echo '<div class="w-50 pr-10">';
    $smarty->assign('data', $simple_booking->listAll($show_past_admin));
    $smarty->display('admin-liste.html');
    echo '</div>';

    echo '<div class="w-50 pl-10">';
    echo '<div class="cntnd_booking-admin-action">
    <h5>' . mi18n("ADMIN_ACTION") . '</h5>
    <div class="form-vertical card">
      <div class="card-body">
        <div class="cntnd_booking-admin-error cntnd_alert cntnd_alert-primary hide">' . mi18n("ADMIN_SUBMIT_ERROR") . '</div>
        <form method="post" id="cntnd_booking-admin" name="cntnd_booking-admin">
          <div class="cntnd_booking-admin-timeslot hide">
            <span class="timeslot"></span>
          </div>
          <div class="form-group">
        		<label for="bemerkungen">Bemerkungen</label>
        		<textarea name="bemerkungen" class="form-control" rows="3"></textarea>
        	</div>
          <button class="btn btn-primary" type="submit">' . mi18n("SAVE") . '</button>
          <button class="btn btn-dark cntnd_booking-admin-delete" type="button">' . mi18n("DELETE") . '</button>
          <button class="btn cntnd_booking-admin-cancel" type="reset">' . mi18n("RESET") . '</button>
          <input type="hidden" name="resid" />
          <input type="hidden" name="action" value="save" />
          <p><small>' . mi18n("ADMIN_DELETE_HINT") . '</small></p>
          <div class="d-flex form-group">
            <span>' . mi18n("EMAIL") . '</span>
            <div class="form-check form-check-inline w-auto">
              <input id="email_senden" class="form-check-input" type="checkbox" name="email_senden" value="true" checked />
              <label for="email_senden" class="form-check-label">' . mi18n("EMAIL_SEND") . '</label>
            </div>
          </div>
        </form>
      </div>
    </div>
  </div>';
    echo '</div>';

    echo '</div>';

    echo '</div>';
    // endregion

    // CONTENT: ORDER
    echo '<div id="simple_booking_order" class="tabs__content--pane">';

    echo '<div class="m-2">';

    echo '<h5>Manuelle Buchungen</h5>';

    echo '<div class="d-flex pt-2">';
    echo '<div class="w-50 pr-10">';
    $smarty->assign('data', $simple_booking->renderData($recurrent));
    $smarty->display('admin-order-liste.html');
    echo '</div>';
    echo '<div class="w-50 pl-10">';

    echo '<div class="cntnd_booking-admin-order-action">';
    echo '<div class="form-vertical card">
            <div class="card-body">
                <div class="cntnd_booking-admin-error cntnd_alert cntnd_alert-primary hide">' . mi18n("ADMIN_SUBMIT_ERROR") . '</div>
                <form method="post" id="cntnd_booking-admin-order" name="cntnd_booking-admin-order">';
    $smarty->display('admin-order-form.html');
    echo'           <input type="hidden" name="cntnd_booking-admin-order[booking]" id="cntnd_booking-admin-order_booking" />
                    <input type="hidden" name="cntnd_booking-order" value="save" />
                    <button class="btn btn-primary" type="submit">' . mi18n("SAVE") . '</button>
                </form>
            </div>
          </div>';
    echo '</div>';

    echo '</div>';

    echo '</div>';
    echo '</div>';
    echo '</div>';
    // endregion

    // CONTENT: CONFIG
    echo '<div id="simple_booking_config_content" class="tabs__content--pane ' . (!$has_config && !$interval ? "active" : "") . '">';

    echo '<div class="m-2">';

    echo '<form method="post" id="cntnd_booking-config" name="cntnd_booking-config">';
    $simple_booking->renderConfig($recurrent);
    echo '<input type="hidden" name="cntnd_booking-config" value="save" />';
    echo '<input type="hidden" name="cntnd_booking-recurrent" value="' . $recurrent . '" />';
    echo '</form>';

    echo '</div>';

    echo '</div>';
    // endregion

    // CONTENT: PAYREXX
    echo '<div id="simple_booking_payment_content" class="tabs__content--pane">';

    echo '<div class="m-2">';

    echo '<h5>Transaktionen</h5>';
    $smarty->assign('payments', $simple_booking->payments());
    $smarty->display('admin-payments-liste.html');

    echo '</div>';

    echo '</div>';
    // endregion


    // CONTENT: PAYREXX CONFIG
    echo '<div id="simple_booking_payment_config_content" class="tabs__content--pane ' . ($is_payment ? "active" : "") . '">';

    echo '<div class="m-2">';

    echo '<h5>Konfiguration</h5>';
    echo '<p>Die konfiguration für das Payment Modul befindet sich unter payments.schuepfenried.ch (Order und Webhook) als .env Datei.</p>';

    echo '<hr />';

    echo '<form method="post" id="cntnd_booking-payrexx_price_name" name="cntnd_booking-payrexx_price_name">';
    echo '<h5>Preis-Namen</h5>';
    $simple_booking->renderPriceNameConfig();
    echo '<input type="hidden" name="cntnd_booking-payrexx_price_name" value="save" />';
    echo '</form>';

    echo '<hr />';

    echo '<form method="post" id="cntnd_booking-payrexx_price_config" name="cntnd_booking-payrexx_price_config">';
    echo '<h5>Preise</h5>';
    $simple_booking->renderPaymentPriceConfig();
    echo '<input type="hidden" name="cntnd_booking-payrexx_price_config" value="save" />';
    echo '</form>';

    echo '</div>';

    echo '</div>';
    // endregion
    echo '</div>';

    // endregion
    echo '</div>';
} else {
    // PUBLIC
    $uriBuilder = cUriBuilderFrontcontent::getInstance();
    $uriBuilder->buildUrl(['idart' => $idart], true);
    $redirect = $uriBuilder->getUrl();

    // REFRESH
    $rand = mt_rand();
    $_SESSION['rand'] = $rand;

    if (!empty($_GET['result']) && $_GET['result'] == "success") {
        echo '<div class="cntnd_alert cntnd_alert-primary">' . mi18n("SUCCESS") . '</div>';
    }
    echo '<div class="cntnd_booking">';
    // todo config action
    echo '<form method="post" id="cntnd_booking-reservation" name="cntnd_booking-reservation" action="https://payment.schuepfenried.ch/order/">';

    // display booking
    $data = $simple_booking->renderData($recurrent);
    $smarty->assign('data', $data);
    $smarty->assign('recurrent', $recurrent);
    $smarty->assign('interval', $interval);
    $smarty->assign('one_click', $one_click);
    $smarty->assign('pagination', ($show_daterange != "all"));
    $smarty->display('booking.html');

    // show messages
    $result = empty($_GET['result']) ? '' : (string)$_GET['result'];
    $error = empty($_GET['error']) ? '' : (string)$_GET['error'];
    if (in_array($result, ['failure', 'failed', 'cancel']) || !empty($error)) {
        echo '<div id="cntnd_booking-form"></div>';
    }
    $failureMsg = ($error == "failure") ? '' : 'hide';
    echo '<div class="cntnd_alert cntnd_alert-danger cntnd_booking-validation ' . $failureMsg . '">';
    echo mi18n("VALIDATION");
    echo '<ul>';
    echo '<li class="cntnd_booking-validation-required">' . mi18n("VALIDATION_REQUIRED") . '</li>';
    echo '<li class="cntnd_booking-validation-dates">' . mi18n("VALIDATION_DATES") . '</li>';
    echo '</ul>';
    echo '</div>';

    // messages from the payment module (never output the value itself)
    $message = '';
    if ($result == "cancel") {
        $message = mi18n("PAYMENT_CANCELLED");
    } else if ($result == "failed") {
        $message = mi18n("PAYMENT_FAILED");
    } else if ($error == "error") {
        $message = mi18n("FAILURE");
    } else if ($error == "error_free") {
        $message = mi18n("VALIDATION_FREE_SLOTS");
    } else if ($error == "transaction_failure") {
        $message = mi18n("TRANSACTION_FAILURE");
    } else if ($error == "giftcard_failure") {
        $message = mi18n("GIFTCARD_FAILURE");
    } else if (!empty($error) && $error != "failure") {
        // "payment" and every other error of the payment system
        $message = mi18n("PAYMENT_FAILURE");
    }
    if (!empty($message)) {
        echo '<div class="cntnd_alert cntnd_alert-danger">' . $message . '</div>';
    }

    // display form
    $smarty->assign('recurrent', $recurrent);
    $smarty->assign('interval', $interval);
    $smarty->display('form.html');

    echo '<button type="submit" class="btn btn-primary">' . mi18n("SAVE") . '</button>';
    echo '<button type="reset" class="btn">' . mi18n("RESET") . '</button>';
    echo '<input type="hidden" name="required" id="cntnd_booking-required" />';
    echo '<input type="hidden" name="fields" id="cntnd_booking-fields" />';
    echo '<input type="hidden" name="one_click_booking" value="' . $one_click . '" id="cntnd_booking-one_click_booking" />';
    echo '<input type="hidden" name="rand" value="' . $rand . '" />';
    echo '<input type="hidden" name="idart" value="' . $idart . '" />';
    echo '<input type="hidden" name="redirect" value="' . $redirect . '" />';
    echo '<input type="hidden" name="giftcard_uuid" id="giftcard_uuid"/>';
    echo '<input type="hidden" name="booking_label" value="' . $booking_label . '"/>';
    echo '</form>';
    echo '</div>';
}
?>
