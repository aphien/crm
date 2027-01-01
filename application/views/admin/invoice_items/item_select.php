<?php defined('BASEPATH') or exit('No direct script access allowed');
// Filter invoice items dropdown to show ONLY items synced from Stok Bahan Baku (tblkv_materials)
$kvCI = &get_instance();
$kvStockItemIds = [];
if (isset($kvCI->db) && $kvCI->db->table_exists(db_prefix() . 'kv_materials') && $kvCI->db->field_exists('invoice_item_id', db_prefix() . 'kv_materials')) {
    $matRows = $kvCI->db->select('invoice_item_id')->where('invoice_item_id >', 0)->get(db_prefix() . 'kv_materials')->result_array();
    foreach ($matRows as $mr) {
        $kvStockItemIds[(int) $mr['invoice_item_id']] = true;
    }
}
$kvFilteredItems = [];
foreach ((array) $items as $group_id => $_items) {
    $matched = [];
    foreach ((array) $_items as $item) {
        if (isset($kvStockItemIds[(int) ($item['id'] ?? 0)])) {
            $matched[] = $item;
        }
    }
    if (!empty($matched)) {
        $kvFilteredItems[$group_id] = $matched;
    }
}
?>
<div class="form-group mbot25 items-wrapper select-placeholder">
  <div class="items-select-wrapper">
     <select name="item_select" class="selectpicker no-margin" data-width="100%" id="item_select" data-none-selected-text="Pilih Item dari Stok Bahan Baku" data-live-search="true">
      <option value=""></option>
      <?php foreach ($kvFilteredItems as $group_id => $_items) { ?>
      <optgroup data-group-id="<?php echo $group_id; ?>" label="<?php echo html_escape($_items[0]['group_name'] ?: 'Bahan Baku'); ?>">
       <?php foreach ($_items as $item) {
           $cleanRate = (float) ($item['rate'] ?? 0);
           $rateLbl   = $cleanRate > 0 ? ('(Rp ' . number_format($cleanRate, 0, ',', '.') . ') ') : '';
       ?>
       <option value="<?php echo (int) $item['id']; ?>" data-subtext="<?php echo html_escape(strip_tags(mb_substr((string) ($item['long_description'] ?? ''), 0, 200))); ?>"><?php echo $rateLbl . html_escape($item['description']); ?></option>
       <?php } ?>
     </optgroup>
     <?php } ?>
   </select>
 </div>
</div>
