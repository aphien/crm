<?php defined('BASEPATH') or exit('No direct script access allowed'); ?>
<ul class="nav nav-tabs" role="tablist">
    <li role="presentation" class="active">
        <a href="#general" aria-controls="general" role="tab" data-toggle="tab"><?php echo _l('settings_group_general'); ?></a>
    </li>
    <li role="presentation">
        <a href="#signature" aria-controls="general" role="tab" data-toggle="tab"><?php echo _l('signature'); ?></a>
    </li>
    <li role="presentation">
        <a href="#formats" aria-controls="invoice" role="tab" data-toggle="tab"><?php echo _l('pdf_formats'); ?></a>
    </li>
</ul>
<div class="tab-content mtop30">

    <div role="tabpanel" class="tab-pane active" id="general">

        <?php $fonts = get_pdf_fonts_list(); ?>
        <label class="control-label"><?php echo _l('settings_pdf_font'); ?></label>
        <select name="settings[pdf_font]" class="selectpicker" data-width="100%" data-live-search="true" data-none-selected-text="<?php echo _l('dropdown_non_selected_tex'); ?>">
            <?php
            foreach($fonts as $font){
                $selected = '';
                if(get_option('pdf_font') == $font){
                    $selected = 'selected';
                }
                echo '<option value="'.$font.'" '.$selected.'>'.$font.'</option>';
            }
            ?>
        </select>
        <hr />
        <?php render_yes_no_option('swap_pdf_info','swap_pdf_info'); ?>
        <hr />
        <?php echo render_input('settings[pdf_font_size]','settings_pdf_font_size',get_option('pdf_font_size'),'number'); ?>
        <hr />
        <?php echo render_color_picker('settings[pdf_table_heading_color]',_l('settings_pdf_table_heading_color'),get_option('pdf_table_heading_color')); ?>
        <hr />
        <?php echo render_color_picker('settings[pdf_table_heading_text_color]',_l('settings_pdf_table_heading_text_color'),get_option('pdf_table_heading_text_color')); ?>
        <hr />
        <?php echo render_input('settings[custom_pdf_logo_image_url]','settings_custom_pdf_logo_image_url',get_option('custom_pdf_logo_image_url'),'text',array('data-toggle'=>'tooltip','title'=>'settings_custom_pdf_logo_image_url_tooltip')); ?>
        <hr />
        <?php echo render_input('settings[pdf_logo_width]','pdf_logo_width',get_option('pdf_logo_width'),'number'); ?>
        <hr />
        <?php render_yes_no_option('show_status_on_pdf_ei',_l('show_status_on_pdf',_l('invoice').'/'._l('estimate').'/'._l('credit_note'))); ?>
        <hr />

        <?php render_yes_no_option('show_pay_link_to_invoice_pdf','show_pay_link_to_invoice_pdf'); ?>
        <hr />
        <?php render_yes_no_option('show_transactions_on_invoice_pdf','show_transactions_on_invoice_pdf'); ?>
        <hr />
        <?php render_yes_no_option('show_page_number_on_pdf','show_page_number_on_pdf'); ?>
    </div>
    <div role="tabpanel" class="tab-pane" id="signature">
     <?php render_yes_no_option('show_pdf_signature_invoice','show_pdf_signature_invoice'); ?>
     <hr />
     <?php render_yes_no_option('show_pdf_signature_estimate','show_pdf_signature_estimate'); ?>
     <hr />
     <?php render_yes_no_option('show_pdf_signature_credit_note','show_pdf_signature_credit_note'); ?>
     <hr />
     <?php render_yes_no_option('show_pdf_signature_contract','show_pdf_signature_contract'); ?>
     <hr />
     <?php render_yes_no_option('show_pdf_signature_proposal','show_pdf_signature_proposal'); ?>
     <hr />
     <?php $signature = get_option('signature_image'); ?>
     <?php if($signature != ''){ ?>
     <div class="form-group">
        <div class="row">
            <div class="col-md-9">
                <img src="<?php echo base_url('uploads/company/'.$signature); ?>" class="img img-responsive">
            </div>
            <?php if(has_permission('settings','','delete')){ ?>
            <div class="col-md-3 text-right">
                <a href="<?php echo admin_url('settings/remove_signature_image'); ?>" class="_delete text-danger"><i class="fa fa-remove"></i></a>
            </div>
            <?php } ?>
        </div>
    </div>
    <div class="clearfix"></div>
    <?php } else { ?>
    <div class="form-group">
        <label for="signature_image" class="control-label"><?php echo _l('signature_image'); ?></label>
        <input type="file" name="signature_image" class="form-control">
    </div>
    <?php } ?>
    <?php hooks()->do_action('after_pdf_signature_settings_fields'); ?>
</div>
<div role="tabpanel" class="tab-pane" id="formats">
<?php
$kvPdfFormatDocs = [
    'pdf_format_invoice'     => _l('invoice'),
    'pdf_format_estimate'    => _l('estimate') . ' (Penawaran)',
    'pdf_format_payment'     => _l('payment') . ' (Kwitansi)',
    'pdf_format_expense'     => 'Kwitansi Pengeluaran (BKK)',
    'pdf_format_proposal'    => _l('proposal'),
    'pdf_format_credit_note' => _l('credit_note'),
    'pdf_format_contract'    => _l('contract'),
    'pdf_format_statement'   => _l('customer_statement'),
];
$kvPaperChoices = [
    'A4-PORTRAIT'      => 'A4 Portrait Full (210 x 297 mm)',
    'A4-LANDSCAPE'     => 'A4 Landscape Full (297 x 210 mm)',
    'F4-PORTRAIT'      => 'F4 / Folio Portrait Full (215 x 330 mm)',
    'F4-LANDSCAPE'     => 'F4 / Folio Landscape Full (330 x 215 mm)',
    'LETTER-PORTRAIT'  => 'Letter Portrait',
    'LETTER-LANDSCAPE' => 'Letter Landscape',
];
foreach ($kvPdfFormatDocs as $optKey => $docLabel):
    $curVal = strtoupper((string) get_option($optKey)) ?: 'A4-PORTRAIT';
?>
  <label for="<?php echo $optKey; ?>" class="control-label"><?php echo $docLabel; ?></label>
  <select name="settings[<?php echo $optKey; ?>]" id="<?php echo $optKey; ?>" class="selectpicker" data-width="100%">
    <?php foreach ($kvPaperChoices as $pVal => $pLabel): ?>
        <option value="<?php echo $pVal; ?>" <?php echo ($curVal === $pVal) ? 'selected' : ''; ?>><?php echo $pLabel; ?></option>
    <?php endforeach; ?>
  </select>
  <hr />
<?php endforeach; ?>

<?php hooks()->do_action('after_pdf_document_formats'); ?>

</div>
</div>
