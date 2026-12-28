<?php
/**
 * Fired from activate() function.
 *
 * This class defines all post types necessary to run during the plugin's life cycle.
 *
 * @link       padresenlanube.com/
 * @since      1.0.0
 * @package    MAILPN
 * @subpackage MAILPN/includes
 * @author     Padres en la Nube <info@padresenlanube.com>
 */
class MAILPN_Forms {
  // -- Lazy settings sections (AJAX on first open) -------------------------
  // Opt-in mode used only by settings pages: when enabled, the wrapper
  // renders each top-level collapsible section as header + official loader
  // and skips its fields; the fields are rendered later, per section, by
  // mailpn_render_settings_section() in reply to the
  // 'mailpn_settings_section_load' AJAX action. Default off, so every other
  // form (frontend, popups) renders exactly as before.
  public static $mailpn_deferred_sections = false;
  public static $mailpn_deferred_depth = 0;
  public static $mailpn_deferred_top = 0;
  public static $mailpn_deferred_current = '';
  public static $mailpn_deferred_autoload = false;

  public static function mailpn_set_deferred_sections($on) {
    self::$mailpn_deferred_sections = (bool) $on;
    self::$mailpn_deferred_depth = 0;
    self::$mailpn_deferred_top = 0;
    self::$mailpn_deferred_current = '';
    self::$mailpn_deferred_autoload = false;
  }

  /**
   * Render only the fields of one top-level settings section (the slice
   * between its 'start' marker and its matching 'end', nested sections
   * included), with the normal wrapper machinery and saved values.
   */
  public static function mailpn_render_settings_section($options, $section_id) {
    $previous = self::$mailpn_deferred_sections;
    self::$mailpn_deferred_sections = false;
    $html = '';
    $depth = 0;
    $inside = false;
    $top = 0;
    $found = false;
    foreach ((array) $options as $option) {
      if (!is_array($option)) {
        continue;
      }
      $marker = isset($option['section']) ? $option['section'] : '';
      if (!$inside) {
        if ($marker === 'start') {
          if ($depth === 0) {
            $top++;
            $effective_id = isset($option['id']) && $option['id'] !== '' ? $option['id'] : 'mailpn_auto_section_' . $top;
            if ($effective_id === $section_id) {
              $inside = true;
              $found = true;
              $depth = 1;
              continue;
            }
          }
          $depth++;
        } elseif ($marker === 'end' && $depth > 0) {
          $depth--;
        }
        continue;
      }
      if ($marker === 'start') {
        $depth++;
      } elseif ($marker === 'end') {
        $depth--;
        if ($depth === 0) {
          break;
        }
      }
      ob_start();
      $returned = self::mailpn_input_wrapper_builder($option, 'option', 0, 0, 'half');
      $captured = ob_get_clean();
      $html .= $captured;
      if (is_string($returned)) {
        $html .= $returned;
      }
    }
    self::$mailpn_deferred_sections = $previous;
    return $found ? $html : null;
  }

	/**
	 * Plaform forms.
	 *
	 * @since    1.0.0
	 */

  private static function mailpn_upload_icon_for($mailpn_attachment_id) {
    $mailpn_mime = (string) get_post_mime_type($mailpn_attachment_id);
    if (strpos($mailpn_mime, 'video/') === 0) {
      return 'movie';
    }
    if (strpos($mailpn_mime, 'audio/') === 0) {
      return 'audiotrack';
    }
    if (strpos($mailpn_mime, 'image/') === 0) {
      return 'image';
    }
    if ($mailpn_mime === 'application/pdf') {
      return 'picture_as_pdf';
    }
    return 'insert_drive_file';
  }

  private static function mailpn_upload_item_html($mailpn_attachment_id, $mailpn_type) {
    $mailpn_attachment_id = (int) $mailpn_attachment_id;
    if (!$mailpn_attachment_id) {
      return '';
    }
    $mailpn_name = get_the_title($mailpn_attachment_id);
    $mailpn_file = get_attached_file($mailpn_attachment_id);
    if ($mailpn_name === '' && $mailpn_file) {
      $mailpn_name = basename($mailpn_file);
    }
    if ($mailpn_name === '') {
      $mailpn_name = basename((string) wp_get_attachment_url($mailpn_attachment_id));
    }
    $mailpn_size = '';
    if ($mailpn_file && file_exists($mailpn_file)) {
      $mailpn_size = size_format(filesize($mailpn_file));
    }
    /* translators: %s: File name. */
    $mailpn_remove_label = sprintf(__('Remove %s', 'mailpn'), $mailpn_name);
    ob_start();
    ?>
      <div class="mailpn-upload-item" data-mailpn-upload-id="<?php echo esc_attr($mailpn_attachment_id); ?>">
        <span class="mailpn-upload-item-icon">
          <?php if ($mailpn_type === 'image'): ?>
            <?php echo wp_get_attachment_image($mailpn_attachment_id, 'thumbnail', false, ['class' => 'mailpn-upload-item-thumb', 'alt' => '']); ?>
          <?php else: ?>
            <i class="material-icons-outlined" aria-hidden="true"><?php echo esc_html(self::mailpn_upload_icon_for($mailpn_attachment_id)); ?></i>
          <?php endif ?>
        </span>
        <span class="mailpn-upload-item-meta">
          <span class="mailpn-upload-item-name"><?php echo esc_html($mailpn_name); ?></span>
          <?php if ($mailpn_size !== ''): ?>
            <span class="mailpn-upload-item-size"><?php echo esc_html($mailpn_size); ?></span>
          <?php endif ?>
        </span>
        <button type="button" class="mailpn-upload-remove mailpn-tooltip" data-mailpn-upload-remove title="<?php echo esc_attr($mailpn_remove_label); ?>" aria-label="<?php echo esc_attr($mailpn_remove_label); ?>"><i class="material-icons-outlined" aria-hidden="true">close</i></button>
      </div>
    <?php
    return ob_get_clean();
  }

  private static function mailpn_upload_field($mailpn_input, $mailpn_value, $mailpn_type, $mailpn_parent_block, $disabled = 0) {
    $mailpn_blocks = ['image' => 'images', 'video' => 'videos', 'audio' => 'audios', 'file' => 'files'];
    $mailpn_block = $mailpn_blocks[$mailpn_type];
    $mailpn_multiple = !empty($mailpn_input['multiple']);
    $mailpn_labels = [
      'image' => [__('Upload an image', 'mailpn'), __('Upload images', 'mailpn'), __('Edit image', 'mailpn'), __('Edit images', 'mailpn'), 'image'],
      'video' => [__('Upload a video', 'mailpn'), __('Upload videos', 'mailpn'), __('Edit video', 'mailpn'), __('Edit videos', 'mailpn'), 'movie'],
      'audio' => [__('Upload an audio file', 'mailpn'), __('Upload audio files', 'mailpn'), __('Edit audio', 'mailpn'), __('Edit audios', 'mailpn'), 'audiotrack'],
      'file' => [__('Upload a file', 'mailpn'), __('Upload files', 'mailpn'), __('Edit file', 'mailpn'), __('Edit files', 'mailpn'), 'upload_file'],
    ];
    list($mailpn_add_label, $mailpn_add_label_multiple, $mailpn_edit_label, $mailpn_edit_label_multiple, $mailpn_zone_icon) = $mailpn_labels[$mailpn_type];
    $mailpn_add_text = $mailpn_multiple ? $mailpn_add_label_multiple : $mailpn_add_label;
    $mailpn_edit_text = $mailpn_multiple ? $mailpn_edit_label_multiple : $mailpn_edit_label;
    $mailpn_has_value = !empty($mailpn_value);
    ?>
      <div class="mailpn-field mailpn-<?php echo esc_attr($mailpn_block); ?>-block mailpn-upload<?php echo $disabled ? ' mailpn-upload-disabled' : ''; ?>" data-mailpn-upload-type="<?php echo esc_attr($mailpn_type); ?>" data-mailpn-upload-multiple="<?php echo $mailpn_multiple ? 'true' : 'false'; ?>" <?php echo wp_kses_post($mailpn_parent_block); ?><?php echo $mailpn_type === 'image' ? ' data-mailpn-multiple="' . ($mailpn_multiple ? 'true' : 'false') . '"' : ''; ?>>
        <div class="mailpn-upload-list mailpn-<?php echo esc_attr($mailpn_block); ?>">
          <?php if ($mailpn_has_value): ?>
            <?php foreach (explode(',', $mailpn_value) as $mailpn_attachment_id): ?>
              <?php echo self::mailpn_upload_item_html($mailpn_attachment_id, $mailpn_type); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Item markup is built internally by the upload item renderer from escaped values. ?>
            <?php endforeach ?>
          <?php endif ?>
        </div>
        <div class="mailpn-upload-zone mailpn-<?php echo esc_attr($mailpn_type); ?>-btn" role="button" tabindex="0" aria-label="<?php echo esc_attr($mailpn_has_value ? $mailpn_edit_text : $mailpn_add_text); ?>" data-mailpn-upload-add="<?php echo esc_attr($mailpn_add_text); ?>" data-mailpn-upload-edit="<?php echo esc_attr($mailpn_edit_text); ?>">
          <i class="material-icons-outlined mailpn-upload-zone-icon" aria-hidden="true"><?php echo esc_html($mailpn_zone_icon); ?></i>
          <span class="mailpn-upload-zone-label"><?php echo esc_html($mailpn_has_value ? $mailpn_edit_text : $mailpn_add_text); ?></span>
          <span class="mailpn-upload-zone-hint"><?php echo esc_html($mailpn_multiple ? __('Click to choose or drag and drop the files here', 'mailpn') : __('Click to choose or drag and drop the file here', 'mailpn')); ?></span>
        </div>
        <?php if (class_exists('MAILPN_Data')) { echo MAILPN_Data::mailpn_loader(); /* phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Loader markup is built internally by the Data class. */ } ?>
        <input aria-label="<?php echo esc_attr((!empty($mailpn_input['label']) ? wp_strip_all_tags((string) $mailpn_input['label']) : (!empty($mailpn_input['placeholder']) ? (string) $mailpn_input['placeholder'] : (string) ($mailpn_input['id'] ?? '')))); ?>" id="<?php echo esc_attr($mailpn_input['id']); ?>" name="<?php echo esc_attr($mailpn_input['id']); ?>" class="mailpn-display-none mailpn-<?php echo esc_attr($mailpn_type); ?>-input mailpn-upload-value" type="text" value="<?php echo esc_attr($mailpn_value); ?>"/>
      </div>
    <?php
  }

  public static function mailpn_input_builder($mailpn_input, $mailpn_type, $mailpn_id = 0, $disabled = 0, $mailpn_meta_array = 0, $mailpn_array_index = 0) {
    // MAILPN_Forms::mailpn_input_builder($mailpn_input, $mailpn_type, $mailpn_id = 0, $disabled = 0, $mailpn_meta_array = 0, $mailpn_array_index = 0)
    if ($mailpn_meta_array) {
      switch ($mailpn_type) {
        case 'user':
          $user_meta = get_user_meta($mailpn_id, $mailpn_input['id'], true);

          if (is_array($user_meta) && array_key_exists($mailpn_array_index, $user_meta) && !empty($user_meta[$mailpn_array_index])) {
            $mailpn_value = $user_meta[$mailpn_array_index];
          }else{
            if (array_key_exists('value', $mailpn_input)) {
              $mailpn_value = $mailpn_input['value'];
            }else{
              $mailpn_value = '';
            }
          }
          break;
        case 'post':
          $post_meta = get_post_meta($mailpn_id, $mailpn_input['id'], true);

          if (is_array($post_meta) && array_key_exists($mailpn_array_index, $post_meta) && !empty($post_meta[$mailpn_array_index])) {
            $mailpn_value = $post_meta[$mailpn_array_index];
          }else{
            if (array_key_exists('value', $mailpn_input)) {
              $mailpn_value = $mailpn_input['value'];
            }else{
              $mailpn_value = '';
            }
          }
          break;
        case 'option':
          $option = get_option($mailpn_input['id']);

          if (is_array($option) && array_key_exists($mailpn_array_index, $option) && !empty($option[$mailpn_array_index])) {
            $mailpn_value = $option[$mailpn_array_index];
          }else{
            if (array_key_exists('value', $mailpn_input)) {
              $mailpn_value = $mailpn_input['value'];
            }else{
              $mailpn_value = '';
            }
          }
          break;
      }
    }else{
      switch ($mailpn_type) {
        case 'user':
          $user_meta = get_user_meta($mailpn_id, $mailpn_input['id'], true);

          if ($user_meta != '') {
            $mailpn_value = $user_meta;
          }else{
            if (array_key_exists('value', $mailpn_input)) {
              $mailpn_value = $mailpn_input['value'];
            }else{
              $mailpn_value = '';
            }
          }
          break;
        case 'post':
          $post_meta = get_post_meta($mailpn_id, $mailpn_input['id'], true);

          if ($post_meta != '') {
            $mailpn_value = $post_meta;
          }else{
            if (array_key_exists('value', $mailpn_input)) {
              $mailpn_value = $mailpn_input['value'];
            }else{
              $mailpn_value = '';
            }
          }
          break;
        case 'option':
          $option = get_option($mailpn_input['id']);

          // Empty saved value falls back to the field default (e.g. From
          // name/email pre-filled from site identity), except checkboxes
          // where '' is a deliberate "off".
          if ($option !== false && !($option === '' && array_key_exists('default', $mailpn_input) && (!isset($mailpn_input['type']) || $mailpn_input['type'] !== 'checkbox'))) {
            $mailpn_value = $option;
          }else{
            if (array_key_exists('value', $mailpn_input)) {
              $mailpn_value = $mailpn_input['value'];
            }elseif (array_key_exists('default', $mailpn_input)) {
              $mailpn_value = $mailpn_input['default'];
            }else{
              $mailpn_value = '';
            }
          }
          break;
      }
    }

    $mailpn_parent_block = (!empty($mailpn_input['parent']) ? 'data-mailpn-parent="' . $mailpn_input['parent'] . '"' : '') . ' ' . (!empty($mailpn_input['parent_option']) ? 'data-mailpn-parent-option="' . $mailpn_input['parent_option'] . '"' : '');

    switch ($mailpn_input['input']) {
      case 'input':
        switch ($mailpn_input['type']) {
          case 'file':
            if (!empty($mailpn_input['upload'])) {
              $mailpn_upload_accept = !empty($mailpn_input['accept']) ? $mailpn_input['accept'] : '';
              $mailpn_upload_icon = 'cloud_upload';
              $mailpn_upload_label = __('Upload a file', 'mailpn');
              if (strpos($mailpn_upload_accept, 'video') !== false) {
                $mailpn_upload_icon = 'movie';
                $mailpn_upload_label = __('Upload a video', 'mailpn');
              } elseif (strpos($mailpn_upload_accept, 'audio') !== false) {
                $mailpn_upload_icon = 'audiotrack';
                $mailpn_upload_label = __('Upload an audio file', 'mailpn');
              } elseif (strpos($mailpn_upload_accept, 'image') !== false) {
                $mailpn_upload_icon = 'image';
                $mailpn_upload_label = __('Upload an image', 'mailpn');
              }
              $mailpn_upload_is_disabled = ((array_key_exists('disabled', $mailpn_input) && $mailpn_input['disabled'] == 'true') || $disabled);
              ?>
                <div class="mailpn-upload mailpn-upload-raw<?php echo $mailpn_upload_is_disabled ? ' mailpn-upload-disabled' : ''; ?>" data-mailpn-upload-type="raw">
                  <div class="mailpn-upload-list mailpn-upload-raw-list"></div>
                  <div class="mailpn-upload-zone mailpn-upload-raw-zone" role="button" tabindex="0" aria-label="<?php echo esc_attr($mailpn_upload_label); ?>" data-mailpn-upload-add="<?php echo esc_attr($mailpn_upload_label); ?>" data-mailpn-upload-edit="<?php esc_attr_e('Replace file', 'mailpn'); ?>">
                    <i class="material-icons-outlined mailpn-upload-zone-icon" aria-hidden="true"><?php echo esc_html($mailpn_upload_icon); ?></i>
                    <span class="mailpn-upload-zone-label"><?php echo esc_html($mailpn_upload_label); ?></span>
                    <span class="mailpn-upload-zone-hint"><?php esc_html_e('Click to choose or drag and drop the file here', 'mailpn'); ?><?php echo $mailpn_upload_accept !== '' ? ' (' . esc_html($mailpn_upload_accept) . ')' : ''; ?></span>
                  </div>
                  <?php if (class_exists('MAILPN_Data')) { echo MAILPN_Data::mailpn_loader(); /* phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Loader markup is built internally by the Data class. */ } ?>
                  <input <?php echo !empty($mailpn_input['label']) ? 'aria-label="' . esc_attr(wp_strip_all_tags($mailpn_input['label'])) . '"' : ''; ?>
                    id="<?php echo esc_attr($mailpn_input['id']); ?>"
                    name="<?php echo esc_attr($mailpn_input['id']); ?>"
                    class="mailpn-field mailpn-upload-native <?php echo array_key_exists('class', $mailpn_input) ? esc_attr($mailpn_input['class']) : ''; ?>"
                    type="file"
                    <?php echo (!empty($mailpn_input['accept']) ? 'accept="' . esc_attr($mailpn_input['accept']) . '"' : ''); ?>
                    <?php echo ((array_key_exists('required', $mailpn_input) && $mailpn_input['required'] == true) ? 'required' : ''); ?>
                    <?php echo ($mailpn_upload_is_disabled ? 'disabled' : ''); ?>
                  />
                </div>
              <?php
            } else {
              ?>
                <?php if (empty($mailpn_value)): ?>
                  <p class="mailpn-m-10"><?php esc_html_e('No file found', 'mailpn'); ?></p>
                <?php else: ?>
                  <p class="mailpn-m-10">
                    <?php $mailpn_file_meta = get_post_meta($mailpn_id, $mailpn_input['id'], true); ?>
                    <a href="<?php echo esc_url($mailpn_file_meta['url']); ?>" target="_blank"><?php echo esc_html(basename($mailpn_file_meta['url'])); ?></a>
                  </p>
                <?php endif ?>
              <?php
            }
            break;
          case 'checkbox':
            ?>
              <span class="mailpn-switch">
                <input id="<?php echo esc_attr($mailpn_input['id']) . ((array_key_exists('multiple', $mailpn_input) && $mailpn_input['multiple']) ? '[]' : ''); ?>" name="<?php echo esc_attr($mailpn_input['id']) . ((array_key_exists('multiple', $mailpn_input) && $mailpn_input['multiple']) ? '[]' : ''); ?>" class="<?php echo array_key_exists('class', $mailpn_input) ? esc_attr($mailpn_input['class']) : ''; ?> mailpn-checkbox mailpn-checkbox-switch mailpn-field" type="<?php echo esc_attr($mailpn_input['type']); ?>" <?php echo $mailpn_value == 'on' ? 'checked="checked"' : ''; ?> <?php echo (((array_key_exists('disabled', $mailpn_input) && $mailpn_input['disabled'] == 'true') || $disabled) ? 'disabled' : ''); ?> <?php echo ((array_key_exists('required', $mailpn_input) && $mailpn_input['required'] == true) ? 'required' : ''); ?> <?php echo wp_kses_post($mailpn_parent_block); ?>>
                <span class="mailpn-slider mailpn-round"></span>
              </span>
            <?php
            break;
          case 'range':
            ?>
              <div class="mailpn-input-range-wrapper">
                <div class="mailpn-width-100-percent">
                  <?php if (!empty($mailpn_input['mailpn_label_min'])): ?>
                    <p class="mailpn-input-range-label-min"><?php echo esc_html($mailpn_input['mailpn_label_min']); ?></p>
                  <?php endif ?>

                  <?php if (!empty($mailpn_input['mailpn_label_max'])): ?>
                    <p class="mailpn-input-range-label-max"><?php echo esc_html($mailpn_input['mailpn_label_max']); ?></p>
                  <?php endif ?>
                </div>

                <input type="<?php echo esc_attr($mailpn_input['type']); ?>" id="<?php echo esc_attr($mailpn_input['id']) . ((array_key_exists('multiple', $mailpn_input) && $mailpn_input['multiple']) ? '[]' : ''); ?>" name="<?php echo esc_attr($mailpn_input['id']); ?>" class="mailpn-input-range <?php echo array_key_exists('class', $mailpn_input) ? esc_attr($mailpn_input['class']) : ''; ?>" <?php echo ((array_key_exists('required', $mailpn_input) && $mailpn_input['required'] == true) ? 'required' : ''); ?> <?php echo (((array_key_exists('disabled', $mailpn_input) && $mailpn_input['disabled'] == 'true') || $disabled) ? 'disabled' : ''); ?> <?php echo (isset($mailpn_input['mailpn_max']) ? 'max="' . esc_attr($mailpn_input['mailpn_max']) . '"' : ''); ?> <?php echo (isset($mailpn_input['mailpn_min']) ? 'min="' . esc_attr($mailpn_input['mailpn_min']) . '"' : ''); ?> <?php echo (((array_key_exists('step', $mailpn_input) && $mailpn_input['step'] != '')) ? 'step="' . esc_attr($mailpn_input['step']) . '"' : ''); ?> <?php echo (array_key_exists('multiple', $mailpn_input) && $mailpn_input['multiple'] ? 'multiple' : ''); ?> value="<?php echo (!empty($mailpn_input['button_text']) ? esc_html($mailpn_input['button_text']) : esc_html($mailpn_value)); ?>"/>
                <h3 class="mailpn-input-range-output"></h3>
              </div>
            <?php
            break;
          case 'stars':
            $mailpn_stars = !empty($mailpn_input['stars_number']) ? $mailpn_input['stars_number'] : 5;
            ?>
              <div class="mailpn-input-stars-wrapper">
                <div class="mailpn-width-100-percent">
                  <?php if (!empty($mailpn_input['mailpn_label_min'])): ?>
                    <p class="mailpn-input-stars-label-min"><?php echo esc_html($mailpn_input['mailpn_label_min']); ?></p>
                  <?php endif ?>

                  <?php if (!empty($mailpn_input['mailpn_label_max'])): ?>
                    <p class="mailpn-input-stars-label-max"><?php echo esc_html($mailpn_input['mailpn_label_max']); ?></p>
                  <?php endif ?>
                </div>

                <div class="mailpn-input-stars mailpn-text-align-center mailpn-pt-20" role="radiogroup" aria-label="<?php esc_attr_e('Rating', 'mailpn'); ?>">
                  <?php foreach (range(1, $mailpn_stars) as $index => $star): ?>
                    <i class="material-icons-outlined mailpn-input-star" role="radio" aria-checked="false" tabindex="<?php echo $index === 0 ? '0' : '-1'; ?>" data-mailpn-star-value="<?php echo esc_attr($star); ?>">star_border</i>
                  <?php endforeach ?>
                </div>

                <input type="number" <?php echo ((array_key_exists('required', $mailpn_input) && $mailpn_input['required'] == true) ? 'required' : ''); ?> <?php echo ((array_key_exists('disabled', $mailpn_input) && $mailpn_input['disabled'] == 'true') ? 'disabled' : ''); ?> id="<?php echo esc_attr($mailpn_input['id']) . ((array_key_exists('multiple', $mailpn_input) && $mailpn_input['multiple']) ? '[]' : ''); ?>" name="<?php echo esc_attr($mailpn_input['id']); ?>" class="mailpn-input-hidden-stars <?php echo array_key_exists('class', $mailpn_input) ? esc_attr($mailpn_input['class']) : ''; ?>" min="1" max="<?php echo esc_attr($mailpn_stars) ?>">
              </div>
            <?php
            break;
          case 'submit':
            ?>
              <div class="mailpn-text-align-right">
                <input type="submit" value="<?php echo esc_attr($mailpn_input['value']); ?>" name="<?php echo esc_attr($mailpn_input['id']); ?>" id="<?php echo esc_attr($mailpn_input['id']); ?>" class="mailpn-btn" data-mailpn-type="<?php echo esc_attr($mailpn_type); ?>" data-mailpn-subtype="<?php echo ((array_key_exists('subtype', $mailpn_input)) ? esc_attr($mailpn_input['subtype']) : ''); ?>" data-mailpn-user-id="<?php echo esc_attr($mailpn_id); ?>" data-mailpn-post-id="<?php echo !empty(get_the_ID()) ? esc_attr(get_the_ID()) : ''; ?>"/><?php esc_html(MAILPN_Data::mailpn_loader()); ?>
              </div>
            <?php
            break;
          case 'hidden':
            ?>
              <input type="hidden" id="<?php echo esc_attr($mailpn_input['id']); ?>" name="<?php echo esc_attr($mailpn_input['id']); ?>" value="<?php echo esc_attr($mailpn_value); ?>" <?php echo (array_key_exists('multiple', $mailpn_input) && $mailpn_input['multiple'] == 'true' ? 'multiple' : ''); ?>>
            <?php
            break;
          case 'nonce':
            ?>
              <input type="hidden" id="<?php echo esc_attr($mailpn_input['id']); ?>" name="<?php echo esc_attr($mailpn_input['id']); ?>" value="<?php echo esc_attr(wp_create_nonce(is_admin() ? 'mailpn-admin-nonce' : 'mailpn-public-nonce')); ?>" <?php echo (array_key_exists('multiple', $mailpn_input) && $mailpn_input['multiple'] == 'true' ? 'multiple' : ''); ?>>
            <?php
            break;
          case 'password':
            ?>
              <?php /* The strength meter is a front-end aid only: in wp-admin (settings) password fields render just the show/hide eye, whatever the field declares or any setting says. */ ?>
              <?php $mailpn_password_strength = (!is_admin() && array_key_exists('password_strength', $mailpn_input) && $mailpn_input['password_strength'] == 'true'); ?>
              <div class="mailpn-password-checker">
                <div class="mailpn-password-input mailpn-position-relative">
                  <input id="<?php echo esc_attr($mailpn_input['id']) . ((array_key_exists('multiple', $mailpn_input) && $mailpn_input['multiple'] == 'true') ? '[]' : ''); ?>" name="<?php echo esc_attr($mailpn_input['id']) . ((array_key_exists('multiple', $mailpn_input) && $mailpn_input['multiple'] == 'true') ? '[]' : ''); ?>" <?php echo (array_key_exists('multiple', $mailpn_input) && $mailpn_input['multiple'] == 'true' ? 'multiple' : ''); ?> class="mailpn-field<?php echo $mailpn_password_strength ? ' mailpn-password-strength' : ''; ?> <?php echo array_key_exists('class', $mailpn_input) ? esc_attr($mailpn_input['class']) : ''; ?>" type="<?php echo esc_attr($mailpn_input['type']); ?>" <?php echo ((array_key_exists('required', $mailpn_input) && $mailpn_input['required'] == 'true') ? 'required' : ''); ?> <?php echo ((array_key_exists('disabled', $mailpn_input) && $mailpn_input['disabled'] == 'true') ? 'disabled' : ''); ?> value="<?php echo (!empty($mailpn_input['button_text']) ? esc_html($mailpn_input['button_text']) : esc_attr($mailpn_value)); ?>" placeholder="<?php echo (array_key_exists('placeholder', $mailpn_input) ? esc_attr($mailpn_input['placeholder']) : ''); ?>" <?php echo wp_kses_post($mailpn_parent_block); ?>/>

                  <a href="#" class="mailpn-show-pass mailpn-cursor-pointer mailpn-tooltip" role="button" aria-pressed="false" title="<?php esc_attr_e('Show password', 'mailpn'); ?>" aria-label="<?php esc_attr_e('Show password', 'mailpn'); ?>" data-mailpn-show-label="<?php esc_attr_e('Show password', 'mailpn'); ?>" data-mailpn-hide-label="<?php esc_attr_e('Hide password', 'mailpn'); ?>">
                    <i class="material-icons-outlined mailpn-font-size-20 mailpn-vertical-align-middle" aria-hidden="true">visibility</i>
                  </a>
                </div>

                <?php if ($mailpn_password_strength) { ?>
                <div id="mailpn-popover-pass" class="mailpn-password-popover mailpn-display-none-soft">
                  <div class="mailpn-progress-bar-wrapper">
                    <div class="mailpn-password-strength-bar"></div>
                  </div>

                  <h3 class="mailpn-mt-20"><?php esc_html_e('Password strength checker', 'mailpn'); ?> <i class="material-icons-outlined mailpn-cursor-pointer mailpn-close-icon mailpn-mt-30">close</i></h3>
                  <ul class="mailpn-list-style-none">
                    <li class="low-upper-case">
                      <i class="material-icons-outlined mailpn-font-size-20 mailpn-vertical-align-middle">radio_button_unchecked</i>
                      <span><?php esc_html_e('Lowercase & Uppercase', 'mailpn'); ?></span>
                    </li>
                    <li class="one-number">
                      <i class="material-icons-outlined mailpn-font-size-20 mailpn-vertical-align-middle">radio_button_unchecked</i>
                      <span><?php esc_html_e('Number (0-9)', 'mailpn'); ?></span>
                    </li>
                    <li class="one-special-char">
                      <i class="material-icons-outlined mailpn-font-size-20 mailpn-vertical-align-middle">radio_button_unchecked</i>
                      <span><?php esc_html_e('Special Character (!@#$%^&*)', 'mailpn'); ?></span>
                    </li>
                    <li class="eight-character">
                      <i class="material-icons-outlined mailpn-font-size-20 mailpn-vertical-align-middle">radio_button_unchecked</i>
                      <span><?php esc_html_e('At least 8 characters', 'mailpn'); ?></span>
                    </li>
                  </ul>
                </div>
                <?php } ?>
              </div>
            <?php
            break;
          default:
            ?>
              <input id="<?php echo esc_attr($mailpn_input['id']) . ((array_key_exists('multiple', $mailpn_input) && $mailpn_input['multiple']) ? '[]' : ''); ?>" name="<?php echo esc_attr($mailpn_input['id']) . ((array_key_exists('multiple', $mailpn_input) && $mailpn_input['multiple']) ? '[]' : ''); ?>" <?php echo (array_key_exists('multiple', $mailpn_input) && $mailpn_input['multiple'] ? 'multiple' : ''); ?> class="mailpn-field <?php echo array_key_exists('class', $mailpn_input) ? esc_attr($mailpn_input['class']) : ''; ?>" type="<?php echo esc_attr($mailpn_input['type']); ?>" <?php echo ((array_key_exists('required', $mailpn_input) && $mailpn_input['required'] == true) ? 'required' : ''); ?> <?php echo (((array_key_exists('disabled', $mailpn_input) && $mailpn_input['disabled'] == 'true') || $disabled) ? 'disabled' : ''); ?> <?php echo (((array_key_exists('step', $mailpn_input) && $mailpn_input['step'] != '')) ? 'step="' . esc_attr($mailpn_input['step']) . '"' : ''); ?> <?php echo (isset($mailpn_input['max']) ? 'max="' . esc_attr($mailpn_input['max']) . '"' : ''); ?> <?php echo (isset($mailpn_input['min']) ? 'min="' . esc_attr($mailpn_input['min']) . '"' : ''); ?> <?php echo (isset($mailpn_input['pattern']) ? 'pattern="' . esc_attr($mailpn_input['pattern']) . '"' : ''); ?> <?php echo (isset($mailpn_input['accept']) ? 'accept="' . esc_attr($mailpn_input['accept']) . '"' : ''); ?> <?php if ($mailpn_input['type'] !== 'file'): ?>value="<?php echo (!empty($mailpn_input['button_text']) ? esc_html($mailpn_input['button_text']) : esc_html($mailpn_value)); ?>"<?php endif; ?> placeholder="<?php echo (array_key_exists('placeholder', $mailpn_input) ? esc_html($mailpn_input['placeholder']) : ''); ?>" <?php echo wp_kses_post($mailpn_parent_block); ?>/>
            <?php
            break;
        }
        break;
      case 'select':
        ?>
          <select <?php echo ((array_key_exists('required', $mailpn_input) && $mailpn_input['required'] == true) ? 'required' : ''); ?> <?php echo (((array_key_exists('disabled', $mailpn_input) && $mailpn_input['disabled'] == 'true') || $disabled) ? 'disabled' : ''); ?> <?php echo (array_key_exists('multiple', $mailpn_input) && $mailpn_input['multiple'] ? 'multiple' : ''); ?> id="<?php echo esc_attr($mailpn_input['id']) . ((array_key_exists('multiple', $mailpn_input) && $mailpn_input['multiple']) ? '[]' : ''); ?>" name="<?php echo esc_attr($mailpn_input['id']) . ((array_key_exists('multiple', $mailpn_input) && $mailpn_input['multiple']) ? '[]' : ''); ?>" class="mailpn-field <?php echo array_key_exists('class', $mailpn_input) ? esc_attr($mailpn_input['class']) : ''; ?>" placeholder="<?php echo (array_key_exists('placeholder', $mailpn_input) ? esc_attr($mailpn_input['placeholder']) : ''); ?>" data-placeholder="<?php echo (array_key_exists('placeholder', $mailpn_input) ? esc_attr($mailpn_input['placeholder']) : ''); ?>" <?php echo wp_kses_post($mailpn_parent_block); ?>>

            <?php if (array_key_exists('multiple', $mailpn_input) && $mailpn_input['multiple']): ?>
              <?php 
                switch ($mailpn_type) {
                  case 'user':
                    $mailpn_selected_values = get_user_meta($mailpn_id, $mailpn_input['id'], true);
                    $mailpn_selected_values = !empty($mailpn_selected_values) ? $mailpn_selected_values : [];
                    break;
                  case 'post':
                    $mailpn_selected_values = get_post_meta($mailpn_id, $mailpn_input['id'], true);
                    $mailpn_selected_values = !empty($mailpn_selected_values) ? $mailpn_selected_values : [];
                    break;
                  case 'option':
                    $mailpn_selected_values = get_option($mailpn_input['id']);
                    $mailpn_selected_values = !empty($mailpn_selected_values) ? $mailpn_selected_values : [];
                    break;
                }
              ?>
              
              <?php foreach ($mailpn_input['options'] as $mailpn_input_option_key => $mailpn_input_option_value): ?>
                <option value="<?php echo esc_attr($mailpn_input_option_key); ?>" <?php echo ((array_key_exists('all_selected', $mailpn_input) && $mailpn_input['all_selected'] == 'true') || (is_array($mailpn_selected_values) && in_array($mailpn_input_option_key, $mailpn_selected_values)) ? 'selected' : ''); ?> <?php echo ($mailpn_input['id'] === 'mailpn_font_family' ? 'style="font-family: ' . esc_attr($mailpn_input_option_key) . ';"' : ''); ?>><?php echo esc_html($mailpn_input_option_value) ?></option>
              <?php endforeach ?>
            <?php else: ?>
              <option value="" <?php echo $mailpn_value == '' ? 'selected' : '';?>><?php esc_html_e('Select an option', 'mailpn'); ?></option>
              
              <?php foreach ($mailpn_input['options'] as $mailpn_input_option_key => $mailpn_input_option_value): ?>
                <option value="<?php echo esc_attr($mailpn_input_option_key); ?>" <?php echo ((array_key_exists('all_selected', $mailpn_input) && $mailpn_input['all_selected'] == 'true') || ($mailpn_value != '' && $mailpn_input_option_key == $mailpn_value) ? 'selected' : ''); ?> <?php echo ($mailpn_input['id'] === 'mailpn_font_family' ? 'style="font-family: ' . esc_attr($mailpn_input_option_key) . ';"' : ''); ?>><?php echo esc_html($mailpn_input_option_value); ?></option>
              <?php endforeach ?>
            <?php endif ?>
          </select>
        <?php
        break;
      case 'textarea':
        ?>
          <textarea id="<?php echo esc_attr($mailpn_input['id']) . ((array_key_exists('multiple', $mailpn_input) && $mailpn_input['multiple']) ? '[]' : ''); ?>" name="<?php echo esc_attr($mailpn_input['id']) . ((array_key_exists('multiple', $mailpn_input) && $mailpn_input['multiple']) ? '[]' : ''); ?>" <?php echo wp_kses_post($mailpn_parent_block); ?> class="mailpn-field <?php echo array_key_exists('class', $mailpn_input) ? esc_attr($mailpn_input['class']) : ''; ?>" <?php echo ((array_key_exists('required', $mailpn_input) && $mailpn_input['required'] == true) ? 'required' : ''); ?> <?php echo (((array_key_exists('disabled', $mailpn_input) && $mailpn_input['disabled'] == 'true') || $disabled) ? 'disabled' : ''); ?> <?php echo (array_key_exists('multiple', $mailpn_input) && $mailpn_input['multiple'] ? 'multiple' : ''); ?> placeholder="<?php echo (array_key_exists('placeholder', $mailpn_input) ? esc_attr($mailpn_input['placeholder']) : ''); ?>"><?php echo esc_html($mailpn_value); ?></textarea>
        <?php
        break;
      case 'image':
        self::mailpn_upload_field($mailpn_input, $mailpn_value, 'image', $mailpn_parent_block, $disabled);
        break;
      case 'video':
        self::mailpn_upload_field($mailpn_input, $mailpn_value, 'video', $mailpn_parent_block, $disabled);
        break;
      case 'audio':
        self::mailpn_upload_field($mailpn_input, $mailpn_value, 'audio', $mailpn_parent_block, $disabled);
        break;
      case 'file':
        self::mailpn_upload_field($mailpn_input, $mailpn_value, 'file', $mailpn_parent_block, $disabled);
        break;
      case 'editor':
        ?>
          <div class="mailpn-field" <?php echo wp_kses_post($mailpn_parent_block); ?>>
            <textarea id="<?php echo esc_attr($mailpn_input['id']); ?>" name="<?php echo esc_attr($mailpn_input['id']); ?>" class="mailpn-input mailpn-width-100-percent mailpn-wysiwyg"><?php echo ((empty($mailpn_value)) ? (array_key_exists('placeholder', $mailpn_input) ? esc_attr($mailpn_input['placeholder']) : '') : esc_html($mailpn_value)); ?></textarea>
          </div>
        <?php
        break;
      case 'html':
        ?>
          <div class="mailpn-field" <?php echo wp_kses_post($mailpn_parent_block); ?>>
            <?php echo !empty($mailpn_input['html_content']) ? wp_kses(do_shortcode($mailpn_input['html_content']), MAILPN_KSES) : ''; ?>
          </div>
        <?php
        break;
      case 'html_multi':
        switch ($mailpn_type) {
          case 'user':
            $html_multi_fields_length = !empty(get_user_meta($mailpn_id, $mailpn_input['html_multi_fields'][0]['id'], true)) ? count(get_user_meta($mailpn_id, $mailpn_input['html_multi_fields'][0]['id'], true)) : 0;
            break;
          case 'post':
            $html_multi_fields_length = !empty(get_post_meta($mailpn_id, $mailpn_input['html_multi_fields'][0]['id'], true)) ? count(get_post_meta($mailpn_id, $mailpn_input['html_multi_fields'][0]['id'], true)) : 0;
            break;
          case 'option':
            $html_multi_fields_length = !empty(get_option($mailpn_input['html_multi_fields'][0]['id'])) ? count(get_option($mailpn_input['html_multi_fields'][0]['id'])) : 0;
        }

        ?>
          <div class="mailpn-field mailpn-html-multi-wrapper mailpn-mb-50" <?php echo wp_kses_post($mailpn_parent_block); ?>>
            <?php if ($html_multi_fields_length): ?>
              <?php foreach (range(0, ($html_multi_fields_length - 1)) as $length_index): ?>
                <div class="mailpn-html-multi-group mailpn-display-table mailpn-width-100-percent">
                  <div class="mailpn-display-inline-table mailpn-width-90-percent">
                    <?php foreach ($mailpn_input['html_multi_fields'] as $index => $html_multi_field): ?>
                      <?php self::mailpn_input_builder($html_multi_field, $mailpn_type, $mailpn_id, false, true, $length_index); ?>
                    <?php endforeach ?>
                  </div>
                  <div class="mailpn-display-inline-table mailpn-width-10-percent mailpn-text-align-center">
                    <i class="material-icons-outlined mailpn-cursor-move mailpn-multi-sorting mailpn-vertical-align-super mailpn-tooltip" title="<?php esc_html_e('Order element', 'mailpn'); ?>">drag_handle</i>
                  </div>

                  <div class="mailpn-text-align-right">
                    <a href="#" class="mailpn-html-multi-remove-btn" aria-label="<?php esc_attr_e('Remove element', 'mailpn'); ?>"><i class="material-icons-outlined mailpn-cursor-pointer mailpn-tooltip" aria-hidden="true" title="<?php esc_html_e('Remove element', 'mailpn'); ?>">remove</i></a>
                  </div>
                </div>
              <?php endforeach ?>
            <?php else: ?>
              <div class="mailpn-html-multi-group mailpn-mb-50">
                <div class="mailpn-display-inline-table mailpn-width-90-percent">
                  <?php foreach ($mailpn_input['html_multi_fields'] as $html_multi_field): ?>
                    <?php self::mailpn_input_builder($html_multi_field, $mailpn_type); ?>
                  <?php endforeach ?>
                </div>
                <div class="mailpn-display-inline-table mailpn-width-10-percent mailpn-text-align-center">
                  <i class="material-icons-outlined mailpn-cursor-move mailpn-multi-sorting mailpn-vertical-align-super mailpn-tooltip" title="<?php esc_html_e('Order element', 'mailpn'); ?>">drag_handle</i>
                </div>

                <div class="mailpn-text-align-right">
                  <a href="#" class="mailpn-html-multi-remove-btn mailpn-tooltip" title="<?php esc_html_e('Remove element', 'mailpn'); ?>"><i class="material-icons-outlined mailpn-cursor-pointer">remove</i></a>
                </div>
              </div>
            <?php endif ?>

            <div class="mailpn-text-align-right">
              <a href="#" class="mailpn-html-multi-add-btn mailpn-tooltip" title="<?php esc_html_e('Add element', 'mailpn'); ?>"><i class="material-icons-outlined mailpn-cursor-pointer mailpn-font-size-40">add</i></a>
            </div>
          </div>
        <?php
        break;
      case 'user_role_selector':
        if (!current_user_can('manage_options')) {
          ?>
          <div class="mailpn-field"><p class="mailpn-color-error"><?php esc_html_e('You do not have permission to manage user roles.', 'mailpn'); ?></p></div>
          <?php
          break;
        }
        $target_role = isset($mailpn_input['role']) ? $mailpn_input['role'] : 'mailpn_role_manager';
        $role_label = isset($mailpn_input['role_label']) ? $mailpn_input['role_label'] : __('MailPN', 'mailpn');
        // mailpn-settings-memory-20261222: this selector renders on the
        // settings page. Loading every full WP_User (with all its meta)
        // exhausted the 512MB memory limit on sites with tens of
        // thousands of users and took the settings page down with a
        // critical error. Resolve role membership with an IDs-only query
        // filtered by role inside the query itself, and load every user
        // with just the columns the markup below prints.
        $user_ids_with_role = array_map('intval', get_users([
          'fields' => 'ids',
          'number' => -1,
          'role' => $target_role,
          'orderby' => 'ID',
          'order' => 'ASC',
        ]));
        $users = get_users([
          'fields' => ['ID', 'display_name', 'user_email'],
          'orderby' => 'display_name',
          'order' => 'ASC',
        ]);
        $users_with_role = array_filter($users, function ($user) use ($user_ids_with_role) {
          return in_array((int) $user->ID, $user_ids_with_role, true);
        });
        ?>
        <div class="mailpn-user-role-selector-wrapper" <?php echo wp_kses_post($mailpn_parent_block); ?>>
          <?php if (!empty($users_with_role)): ?>
            <div class="mailpn-mb-20 mailpn-p-20 mailpn-users-with-role-box">
              <?php /* translators: %s: User role name */ ?>
              <h4 class="mailpn-mb-10"><?php echo esc_html(sprintf(__('Users with %s Role', 'mailpn'), $role_label)); ?> <span class="mailpn-role-badge"><?php echo count($users_with_role); ?></span></h4>
              <div class="mailpn-users-with-role-list">
                <?php foreach ($users_with_role as $user): ?>
                  <div class="mailpn-user-role-item"><i class="material-icons-outlined">person</i> <strong><?php echo esc_html($user->display_name); ?></strong> <span class="mailpn-color-gray">(<?php echo esc_html($user->user_email); ?>)</span></div>
                <?php endforeach; ?>
              </div>
            </div>
          <?php else: ?>
            <?php /* translators: %s: User role name */ ?>
            <div class="mailpn-mb-20 mailpn-p-20 mailpn-alert-warning"><p><i class="material-icons-outlined mailpn-vertical-align-middle">info</i> <?php echo esc_html(sprintf(__('No users currently have the %s role.', 'mailpn'), $role_label)); ?></p></div>
          <?php endif; ?>
          <div class="mailpn-mb-20">
            <label for="mailpn_user_select_<?php echo esc_attr($mailpn_input['id']); ?>" class="mailpn-mb-10 mailpn-display-block"><?php esc_html_e('Select Users', 'mailpn'); ?></label>
            <select id="mailpn_user_select_<?php echo esc_attr($mailpn_input['id']); ?>" class="mailpn-select mailpn-width-100-percent mailpn-user-role-select" multiple size="10" data-role="<?php echo esc_attr($target_role); ?>" data-role-label="<?php echo esc_attr($role_label); ?>">
              <?php foreach ($users as $user): $has_role = in_array((int) $user->ID, $user_ids_with_role, true); ?>
                <option value="<?php echo esc_attr($user->ID); ?>" <?php echo $has_role ? 'data-has-role="true"' : ''; ?>><?php echo esc_html($user->display_name . ' (' . $user->user_email . ')'); ?><?php if ($has_role): ?> ✓<?php endif; ?></option>
              <?php endforeach; ?>
            </select>
          </div>
          <div class="mailpn-role-actions mailpn-mb-20">
            <input type="hidden" class="mailpn-role-nonce" value="<?php echo esc_attr(wp_create_nonce('mailpn-role-assignment')); ?>">
            <?php /* translators: %s: User role name */ ?>
            <div class="mailpn-display-inline-block mailpn-mr-10"><button type="button" class="mailpn-btn-transparent mailpn-assign-role-btn" data-input-id="<?php echo esc_attr($mailpn_input['id']); ?>"> <?php echo esc_html(sprintf(__('Assign %s Role', 'mailpn'), $role_label)); ?></button></div>
            <?php /* translators: %s: User role name */ ?>
            <div class="mailpn-display-inline-block"><button type="button" class="mailpn-btn-transparent mailpn-remove-role-btn" data-input-id="<?php echo esc_attr($mailpn_input['id']); ?>"> <?php echo esc_html(sprintf(__('Remove %s Role', 'mailpn'), $role_label)); ?></button></div>
          </div>
          <div class="mailpn-role-message mailpn-mt-20 mailpn-display-none-soft"></div>
        </div>
        <?php
        break;
      case 'deliverability_checker':
        if (!current_user_can('manage_options')) {
          ?>
          <div class="mailpn-field"><p class="mailpn-color-error"><?php esc_html_e('You do not have permission.', 'mailpn'); ?></p></div>
          <?php
          break;
        }
        ?>
        <div class="mailpn-deliverability-checker-wrapper" id="mailpn-deliverability-checker">
          <div class="mailpn-mb-20">
            <button type="button" class="mailpn-btn mailpn-btn-mini mailpn-btn-transparent" id="mailpn-check-deliverability-btn">
              
              <?php esc_html_e('Check Deliverability', 'mailpn'); ?>
            </button>
          </div>

          <div class="mailpn-deliverability-results mailpn-display-none-soft" id="mailpn-deliverability-results">
            <div class="mailpn-deliverability-score mailpn-mb-20"></div>
            <div class="mailpn-deliverability-checks"></div>
          </div>

          <div class="mailpn-deliverability-loading mailpn-display-none-soft" id="mailpn-deliverability-loading">
            <div class="mailpn-waiting mailpn-display-inline-block">
              <div class="mailpn-loader-circle-waiting">
                <div></div><div></div><div></div><div></div>
              </div>
            </div>
            <span class="mailpn-ml-10"><?php esc_html_e('Analyzing email configuration...', 'mailpn'); ?></span>
          </div>
        </div>
        <?php
        break;
      case 'spam_scan':
        // Scheduled spam & deliverability scan panel (1.0.241): the
        // Run now button, the schedule/result status line and the
        // scan history, rendered by MAILPN_Spam_Scan. The enabled and
        // frequency fields above are regular settings keys saved by
        // the generic options save; this panel stores nothing itself.
        if (class_exists('MAILPN_Spam_Scan')) {
          MAILPN_Spam_Scan::render_panel();
        }
        break;
      case 'mail_audit':
        // Email audit panel (1.0.242): the Run audit button, the
        // schedule status line, the latest audit with its comparison
        // against the previous one and the audit history, rendered
        // by MAILPN_Mail_Audit. The enabled and frequency fields
        // above are regular settings keys saved by the generic
        // options save; this panel stores nothing itself.
        if (class_exists('MAILPN_Mail_Audit')) {
          MAILPN_Mail_Audit::render_panel();
        }
        break;
      case 'bounce_processing':
        // Automatic bounce processing panel (1.0.248): the Test
        // connection and Process now buttons, the configuration
        // status line, the 30-day bounce rate, the last run and
        // the most recent logged bounces, rendered by
        // MAILPN_Bounce_Processor. The configuration fields above
        // are regular settings keys saved by the generic options
        // save; this panel stores nothing itself.
        if (class_exists('MAILPN_Bounce_Processor')) {
          MAILPN_Bounce_Processor::render_panel();
        }
        break;
      case 'header_analyzer':
        if (!current_user_can('manage_options')) {
          ?>
          <div class="mailpn-field"><p class="mailpn-color-error"><?php esc_html_e('You do not have permission.', 'mailpn'); ?></p></div>
          <?php
          break;
        }
        ?>
        <div class="mailpn-header-analyzer-wrapper mailpn-mt-30" id="mailpn-header-analyzer">
          <div class="mailpn-info-box mailpn-info-box-blue">
            <p>
              <i class="material-icons-outlined mailpn-vertical-align-middle mailpn-info-box-icon">info</i>
              <strong><?php esc_html_e('How to get email headers:', 'mailpn'); ?></strong>
            </p>
            <ul>
              <li><strong>Gmail:</strong> <?php esc_html_e('Open email → Click three dots (⋮) → Show original', 'mailpn'); ?></li>
              <li><strong>Outlook:</strong> <?php esc_html_e('Open email → File → Properties → Copy from "Internet headers"', 'mailpn'); ?></li>
              <li><strong>Yahoo:</strong> <?php esc_html_e('Open email → More → View raw message', 'mailpn'); ?></li>
            </ul>
          </div>

          <div class="mailpn-mb-20">
            <label for="mailpn-header-textarea" class="mailpn-mb-10 mailpn-display-block">
              <?php esc_html_e('Paste complete email headers here:', 'mailpn'); ?>
            </label>
            <textarea id="mailpn-header-textarea" class="mailpn-textarea mailpn-width-100-percent mailpn-textarea-monospace" rows="10" placeholder="Received: from mail.example.com...&#10;Authentication-Results: mx.google.com;&#10;DKIM-Signature: v=1; a=rsa-sha256..."></textarea>
          </div>

          <div class="mailpn-mb-20">
            <button type="button" class="mailpn-btn mailpn-btn-mini mailpn-btn-transparent" id="mailpn-analyze-headers-btn">
              
              <?php esc_html_e('Analyze Headers', 'mailpn'); ?>
            </button>
          </div>

          <div class="mailpn-header-analysis-results mailpn-display-none-soft" id="mailpn-header-analysis-results"></div>
        </div>
        <?php
        break;
      case 'external_tester':
        if (!current_user_can('manage_options')) {
          ?>
          <div class="mailpn-field"><p class="mailpn-color-error"><?php esc_html_e('You do not have permission.', 'mailpn'); ?></p></div>
          <?php
          break;
        }
        ?>
        <div class="mailpn-external-tester-wrapper mailpn-mt-30" id="mailpn-external-tester">
          <div class="mailpn-info-box mailpn-info-box-orange">
            <p>
              <i class="material-icons-outlined mailpn-vertical-align-middle mailpn-info-box-icon">info</i>
              <strong><?php esc_html_e('How to use Mail-Tester:', 'mailpn'); ?></strong>
            </p>
            <ol>
              <li><?php esc_html_e('Click "Open Mail-Tester" to get a unique test email address', 'mailpn'); ?></li>
              <li><?php esc_html_e('Copy the email address (e.g., test-xxxxx@srv1.mail-tester.com)', 'mailpn'); ?></li>
              <li><?php esc_html_e('Paste it below and click "Send Test Email"', 'mailpn'); ?></li>
              <li><?php esc_html_e('Go back to Mail-Tester and click "Then check your score" to see results', 'mailpn'); ?></li>
            </ol>
          </div>

          <div class="mailpn-mb-20">
            <button type="button" class="mailpn-btn mailpn-btn-mini mailpn-btn-transparent" id="mailpn-mailtester-btn">
              
              <?php esc_html_e('Open Mail-Tester', 'mailpn'); ?>
            </button>
          </div>

          <div class="mailpn-mb-20">
            <label for="mailpn-tester-email" class="mailpn-mb-10 mailpn-display-block">
              <strong><?php esc_html_e('Paste the test email address:', 'mailpn'); ?></strong>
            </label>
            <div class="mailpn-display-table mailpn-width-100-percent">
              <div class="mailpn-display-inline-table">
                <input type="email" id="mailpn-tester-email" class="mailpn-input mailpn-width-100-percent" placeholder="test-xxxxx@srv1.mail-tester.com" />
              </div>
              <div class="mailpn-display-inline-table">
                <button type="button" class="mailpn-btn mailpn-btn-mini mailpn-btn-transparent mailpn-width-100-percent" id="mailpn-send-test-email-btn">
                  
                  <?php esc_html_e('Send Test Email', 'mailpn'); ?>
                </button>
              </div>
            </div>
          </div>

          <div class="mailpn-test-email-result mailpn-display-none-soft mailpn-mt-20" id="mailpn-test-email-result"></div>
        </div>
        <?php
        break;

      case 'notification_channels':
        // Notification channels settings section (1.0.164): the
        // fields are the MAILPN_Multichannel ones (same names as
        // its own settings page), rendered by that class because
        // their values live in the shared pn_suite_integrations
        // option, not in per-field options. The generic options
        // save ignores their names (they are not settings keys)
        // and MAILPN_Multichannel::handle_options_form_save()
        // stores them on the mailpn_form_save action.
        if (!current_user_can('manage_options')) {
          ?>
          <div class="mailpn-field"><p class="mailpn-color-error"><?php esc_html_e('You do not have permission.', 'mailpn'); ?></p></div>
          <?php
          break;
        }
        if (class_exists('MAILPN_Multichannel')) {
          MAILPN_Multichannel::render_settings_section_fields();
        }
        break;

      case 'campaign_features':
        // Campaign features settings section (1.0.166): the UTM,
        // attribution and A/B fields and listings of the retired
        // standalone "Campaign features" page, rendered by
        // MAILPN_Features because their values live in their own
        // options, not in per-field settings keys. The generic
        // options save ignores their names and
        // MAILPN_Features::handle_options_form_save() stores
        // them on the mailpn_form_save action.
        if (!current_user_can('manage_options')) {
          ?>
          <div class="mailpn-field"><p class="mailpn-color-error"><?php esc_html_e('You do not have permission.', 'mailpn'); ?></p></div>
          <?php
          break;
        }
        if (class_exists('MAILPN_Features')) {
          MAILPN_Features::render_settings_section_fields();
        }
        break;

      case 'ai_integrations':
        // AI Integrations subsection of the "Integrations"
        // settings section (1.0.224): the toggles, webhook URL and
        // secret, and the abilities table of the retired standalone
        // "AI integrations" page, rendered by MAILPN_AI because
        // their values live in its own options. The generic options
        // save ignores their names and
        // MAILPN_AI::handle_options_form_save() stores them on the
        // mailpn_form_save action.
        if (!current_user_can('manage_options')) {
          ?>
          <div class="mailpn-field"><p class="mailpn-color-error"><?php esc_html_e('You do not have permission.', 'mailpn'); ?></p></div>
          <?php
          break;
        }
        if (class_exists('MAILPN_AI')) {
          MAILPN_AI::render_settings_section_fields();
        }
        break;

      case 'segments':
        // "Segments & preferences" settings section (1.0.224): the
        // segment list and editor, the subscription/double opt-in
        // settings and the recent audit of the retired standalone
        // "Segments & preferences" page, rendered by
        // MAILPN_Phase2. Segment writes go through its own AJAX
        // endpoints (the block is not a form of its own inside the
        // settings form); the subscription settings are stored by
        // MAILPN_Phase2::handle_options_form_save() on the
        // mailpn_form_save action.
        if (!current_user_can('manage_options')) {
          ?>
          <div class="mailpn-field"><p class="mailpn-color-error"><?php esc_html_e('You do not have permission.', 'mailpn'); ?></p></div>
          <?php
          break;
        }
        if (class_exists('MAILPN_Phase2')) {
          MAILPN_Phase2::render_settings_section_fields();
        }
        break;

      case 'email_scanner':
        if (!current_user_can('manage_options')) {
          ?>
          <div class="mailpn-field"><p class="mailpn-color-error"><?php esc_html_e('You do not have permission.', 'mailpn'); ?></p></div>
          <?php
          break;
        }
        $scanner_results = get_option('mailpn_scanner_results', []);
        $scanner_last_scan = get_option('mailpn_scanner_last_scan', '');
        ?>
        <div class="mailpn-email-scanner-wrapper">
          <div class="mailpn-mb-20">
            <a id="mailpn-email-scanner-btn" class="mailpn-btn mailpn-btn-mini">
              
              <?php echo empty($scanner_results) ? esc_html__('Scan Plugins for Emails', 'mailpn') : esc_html__('Re-scan', 'mailpn'); ?>
            </a>
            <?php echo wp_kses_post(MAILPN_Data::mailpn_loader()); ?>
          </div>

          <div id="mailpn-scanner-results-container" style="overflow-x:auto;">
            <?php if (!empty($scanner_last_scan)): ?>
              <?php /* translators: %s: Date and time of the last scan */ ?>
              <p class="mailpn-color-gray"><small><?php echo esc_html(sprintf(__('Last scan: %s', 'mailpn'), $scanner_last_scan)); ?></small></p>
            <?php endif; ?>

            <?php if (empty($scanner_results)): ?>
              <p class="mailpn-color-gray"><?php esc_html_e('No scan results yet. Click the button above to scan.', 'mailpn'); ?></p>
            <?php else: ?>
              <?php /* translators: %d: Number of email send points found */ ?>
              <p class="mailpn-mb-10"><strong><?php echo esc_html(sprintf(__('Found %d email send(s) through mailpn', 'mailpn'), count($scanner_results))); ?></strong></p>
              <table class="mailpn-scanner-table" style="width:100%;border-collapse:collapse;font-size:13px;">
                <thead>
                  <tr style="background:#f0f0f0;">
                    <th style="padding:8px 12px;border:1px solid #ddd;text-align:left;"><?php esc_html_e('Plugin', 'mailpn'); ?></th>
                    <th style="padding:8px 12px;border:1px solid #ddd;text-align:left;"><?php esc_html_e('Subject', 'mailpn'); ?></th>
                    <th style="padding:8px 12px;border:1px solid #ddd;text-align:left;"><?php esc_html_e('Content', 'mailpn'); ?></th>
                    <th style="padding:8px 12px;border:1px solid #ddd;text-align:left;"><?php esc_html_e('File', 'mailpn'); ?></th>
                    <th style="padding:8px 12px;border:1px solid #ddd;text-align:center;"><?php esc_html_e('Line', 'mailpn'); ?></th>
                    <th style="padding:8px 12px;border:1px solid #ddd;text-align:center;"><?php esc_html_e('Type', 'mailpn'); ?></th>
                    <th style="padding:8px 12px;border:1px solid #ddd;text-align:center;"><?php esc_html_e('Action', 'mailpn'); ?></th>
                  </tr>
                </thead>
                <tbody>
                  <?php foreach ($scanner_results as $i => $result): ?>
                    <tr style="<?php echo $i % 2 ? 'background:#fafafa;' : ''; ?>">
                      <td style="padding:8px 12px;border:1px solid #ddd;">
                        <?php if (!empty($result['icon'])): ?>
                          <img src="<?php echo esc_url($result['icon']); ?>" alt="" style="width:20px;height:20px;vertical-align:middle;margin-right:6px;border-radius:4px;">
                        <?php else: ?>
                          <span class="dashicons dashicons-admin-plugins" style="font-size:20px;width:20px;height:20px;vertical-align:middle;margin-right:6px;color:#999;"></span>
                        <?php endif; ?>
                        <?php echo esc_html($result['plugin'] ?? ''); ?>
                      </td>
                      <td style="padding:8px 12px;border:1px solid #ddd;">
                        <strong><?php echo esc_html($result['subject'] ?? ''); ?></strong>
                      </td>
                      <td style="padding:8px 12px;border:1px solid #ddd;">
                        <small><?php echo esc_html($result['content'] ?? ''); ?></small>
                      </td>
                      <td style="padding:8px 12px;border:1px solid #ddd;word-break:break-all;">
                        <code style="font-size:11px;"><?php echo esc_html(basename($result['file'] ?? '')); ?></code>
                      </td>
                      <td style="padding:8px 12px;border:1px solid #ddd;text-align:center;"><?php echo esc_html($result['line'] ?? ''); ?></td>
                      <td style="padding:8px 12px;border:1px solid #ddd;text-align:center;">
                        <?php $rtype = $result['type'] ?? 'mailpn_sender'; ?>
                        <span style="background:<?php echo $rtype === 'queue_add' ? '#fff3cd' : '#d4edda'; ?>;padding:2px 8px;border-radius:3px;font-size:11px;">
                          <?php echo esc_html($rtype === 'queue_add' ? 'queue_add()' : '[mailpn-sender]'); ?>
                        </span>
                      </td>
                      <td style="padding:8px 12px;border:1px solid #ddd;text-align:center;">
                        <?php if (!empty($result['template_id'])): ?>
                          <a class="mailpn-btn mailpn-btn-mini mailpn-btn-transparent" href="<?php echo esc_url(admin_url('edit.php?post_type=mailpn_mail')); ?>">
                            <?php esc_html_e('Go to templates', 'mailpn'); ?>
                          </a>
                        <?php else: ?>
                          <a class="mailpn-btn mailpn-btn-mini mailpn-btn-transparent mailpn-scanner-send-test-btn"
                             data-plugin="<?php echo esc_attr($result['plugin'] ?? ''); ?>"
                             data-file="<?php echo esc_attr($result['file'] ?? ''); ?>"
                             data-line="<?php echo esc_attr($result['line'] ?? ''); ?>">
                            <?php esc_html_e('Send Test', 'mailpn'); ?>
                          </a>
                          <span class="mailpn-scanner-test-result"></span>
                        <?php endif; ?>
                      </td>
                    </tr>
                    <tr style="<?php echo $i % 2 ? 'background:#fafafa;' : ''; ?>">
                      <td colspan="7" style="padding:4px 12px 8px;border:1px solid #ddd;border-top:none;">
                        <details>
                          <summary style="cursor:pointer;font-size:12px;color:#666;"><?php esc_html_e('Show code context', 'mailpn'); ?></summary>
                          <pre style="background:#f5f5f5;padding:8px;font-size:11px;overflow-x:auto;margin:4px 0 0;"><?php echo esc_html($result['context'] ?? ''); ?></pre>
                        </details>
                      </td>
                    </tr>
                  <?php endforeach; ?>
                </tbody>
              </table>
            <?php endif; ?>
          </div>
        </div>
        <?php
        break;

      case 'user_notifications_manager':
        if (!current_user_can('manage_options')) {
          echo '<div class="mailpn-info-box mailpn-info-box-red"><p>' . esc_html__('You do not have permission to access this feature.', 'mailpn') . '</p></div>';
          break;
        }
        ?>
        <div class="mailpn-user-notifications-manager-wrapper" id="mailpn-user-notifications-manager">
          <div class="mailpn-mb-20">
            <label for="mailpn-user-search-input" class="mailpn-mb-10 mailpn-display-block">
              <strong><?php esc_html_e('Search user by email or name:', 'mailpn'); ?></strong>
            </label>
            <div class="mailpn-display-table mailpn-width-100-percent">
              <div class="mailpn-display-inline-table mailpn-width-80-percent">
                <input type="text" id="mailpn-user-search-input" class="mailpn-input mailpn-width-100-percent" placeholder="<?php esc_attr_e('Enter email or name...', 'mailpn'); ?>" />
              </div>
              <div class="mailpn-display-inline-table mailpn-width-20-percent">
                <button type="button" class="mailpn-btn mailpn-btn-transparent mailpn-width-100-percent" id="mailpn-user-search-btn">
                  <?php esc_html_e('Search', 'mailpn'); ?>
                </button>
              </div>
            </div>
          </div>

          <div class="mailpn-user-notifications-waiting mailpn-display-none-soft mailpn-text-align-center mailpn-mt-20">
            <div class="mailpn-loader-circle-waiting"><div></div><div></div><div></div><div></div></div>
            <span><?php esc_html_e('Searching users...', 'mailpn'); ?></span>
          </div>

          <div class="mailpn-user-notifications-results" id="mailpn-user-notifications-results"></div>
        </div>
        <?php
        break;
    }
  }

  public static function mailpn_input_wrapper_builder($input_array, $type, $mailpn_id = 0, $disabled = 0, $mailpn_format = 'half'){
    // Lazy settings sections: skip everything inside a deferred section.
    $mailpn_section_marker = (is_array($input_array) && isset($input_array['section'])) ? $input_array['section'] : '';
    if (self::$mailpn_deferred_sections) {
      if ($mailpn_section_marker === 'start') {
        if (self::$mailpn_deferred_depth > 0) {
          self::$mailpn_deferred_depth++;
          return;
        }
        self::$mailpn_deferred_depth = 1;
        self::$mailpn_deferred_top++;
        self::$mailpn_deferred_current = isset($input_array['id']) && $input_array['id'] !== '' ? $input_array['id'] : 'mailpn_auto_section_' . self::$mailpn_deferred_top;
        self::$mailpn_deferred_autoload = (self::$mailpn_deferred_top === 1);
      } elseif ($mailpn_section_marker === 'end') {
        if (self::$mailpn_deferred_depth > 1) {
          self::$mailpn_deferred_depth--;
          return;
        }
        if (self::$mailpn_deferred_depth === 1) {
          self::$mailpn_deferred_depth = 0;
          // The matching deferred 'start' already printed its closing
          // markup decision: fall through and print the end markup, then
          // clear the current-section flag below.
        }
      } elseif ($mailpn_section_marker === 'label') {
        if (self::$mailpn_deferred_depth > 0) {
          return;
        }
      } else {
        if (self::$mailpn_deferred_depth > 0) {
          return;
        }
      }
    }
    // MAILPN_Forms::mailpn_input_wrapper_builder($input_array, $type, $mailpn_id = 0, $disabled = 0, $mailpn_format = 'half')
    ?>
      <?php if (array_key_exists('section', $input_array) && !empty($input_array['section'])): ?>
        <?php if ($input_array['section'] == 'label'): ?>
              <?php $label_color = !empty($input_array['section_color']) ? $input_array['section_color'] : '#7c3aed'; ?>
              <div class="mailpn-sections-label" style="background: <?php echo esc_attr($label_color); ?>;">
                <span><?php echo wp_kses_post($input_array['label']); ?></span>
              </div>
        <?php elseif ($input_array['section'] == 'start'): ?>
          <?php $section_color = !empty($input_array['section_color']) ? $input_array['section_color'] : ''; ?>
          <div class="mailpn-toggle-wrapper mailpn-section-wrapper mailpn-position-relative <?php echo $section_color ? 'mailpn-section-colored' : ''; ?> <?php echo array_key_exists('class', $input_array) ? esc_attr($input_array['class']) : ''; ?>" id="<?php echo array_key_exists('id', $input_array) ? esc_attr($input_array['id']) : ''; ?>"
            <?php echo (self::$mailpn_deferred_sections && self::$mailpn_deferred_current !== '') ? ' data-mailpn-section-lazy="' . esc_attr(self::$mailpn_deferred_current) . '"' . (self::$mailpn_deferred_autoload ? ' data-mailpn-section-autoload="1"' : '') : ''; ?> <?php echo $section_color ? 'style="--mailpn-section-color: ' . esc_attr($section_color) . ';"' : ''; ?>>
            <a href="#" class="mailpn-toggle mailpn-width-100-percent mailpn-text-decoration-none">
              <?php if ($section_color): ?>
                <div class="mailpn-section-header">
                  <label class="mailpn-cursor-pointer"><?php echo wp_kses_post($input_array['label']); ?></label>
                  <i class="material-icons-outlined mailpn-cursor-pointer">add</i>
                </div>
              <?php else: ?>
                <div class="mailpn-display-table mailpn-width-100-percent mailpn-mb-20">
                  <div class="mailpn-display-inline-table mailpn-width-90-percent">
                    <label class="mailpn-cursor-pointer mailpn-mb-20 mailpn-color-main-0"><?php echo wp_kses_post($input_array['label']); ?></label>
                  </div>
                  <div class="mailpn-display-inline-table mailpn-width-10-percent mailpn-text-align-right">
                    <i class="material-icons-outlined mailpn-cursor-pointer mailpn-color-main-0">add</i>
                  </div>
                </div>
              <?php endif; ?>
            </a>

            <div class="mailpn-content mailpn-pl-10 mailpn-toggle-content mailpn-mb-20 mailpn-display-none-soft">
              <?php if (array_key_exists('description', $input_array) && !empty($input_array['description'])): ?>
                <div class="mailpn-section-info-block mailpn-mb-20">
                  <i class="material-icons-outlined mailpn-section-info-icon">info</i>
                  <small><?php echo wp_kses_post($input_array['description']); ?></small>
                </div>
              <?php endif ?>
              <?php if (self::$mailpn_deferred_sections && self::$mailpn_deferred_current !== ''): ?>
                <div class="mailpn-section-lazy-placeholder" data-mailpn-section-lazy-placeholder="<?php echo esc_attr(self::$mailpn_deferred_current); ?>"><?php MAILPN_Data::mailpn_loader(true); ?></div>
              <?php endif; ?>
        <?php elseif ($input_array['section'] == 'end'): ?>
            </div>
          </div>
        <?php endif ?>
      <?php else: ?>
        <div class="mailpn-input-wrapper mailpn-mb-10 <?php echo esc_attr($input_array['id']); ?> <?php echo !empty($input_array['tabs']) ? 'mailpn-input-tabbed' : ''; ?> mailpn-input-field-<?php echo esc_attr($input_array['input']); ?> <?php echo (!empty($input_array['required']) && $input_array['required'] == true) ? 'mailpn-input-field-required' : ''; ?> <?php echo ($disabled) ? 'mailpn-input-field-disabled' : ''; ?>">
          <?php if (array_key_exists('label', $input_array) && !empty($input_array['label'])): ?>
            <div class="mailpn-display-inline-table <?php echo (($mailpn_format == 'half' && !(array_key_exists('type', $input_array) && $input_array['type'] == 'submit') && !(array_key_exists('input', $input_array) && $input_array['input'] == 'button')) ? 'mailpn-width-40-percent' : 'mailpn-width-100-percent'); ?> mailpn-tablet-display-block mailpn-tablet-width-100-percent mailpn-vertical-align-top">
              <div class="mailpn-p-10 <?php echo (array_key_exists('parent', $input_array) && !empty($input_array['parent']) && $input_array['parent'] != 'this') ? 'mailpn-pl-30' : ''; ?>">
                <label class="mailpn-vertical-align-middle mailpn-display-block <?php echo (array_key_exists('description', $input_array) && !empty($input_array['description'])) ? 'mailpn-toggle' : ''; ?>" for="<?php echo esc_attr($input_array['id']); ?>"><?php echo esc_attr($input_array['label']); ?> <?php echo (array_key_exists('required', $input_array) && !empty($input_array['required']) && $input_array['required'] == true) ? '<span class="mailpn-tooltip" title="' . esc_html(__('Required field', 'mailpn')) . '">*</span>' : ''; ?><?php echo (array_key_exists('description', $input_array) && !empty($input_array['description'])) ? '<i class="material-icons-outlined mailpn-cursor-pointer mailpn-float-right">add</i>' : ''; ?></label>

                <?php if (array_key_exists('description', $input_array) && !empty($input_array['description'])): ?>
                  <div class="mailpn-toggle-content mailpn-display-none-soft">
                    <small><?php echo wp_kses_post(wp_specialchars_decode($input_array['description'])); ?></small>
                  </div>
                <?php endif ?>
              </div>
            </div>
          <?php endif ?>

          <div class="mailpn-display-inline-table <?php echo ((array_key_exists('label', $input_array) && empty($input_array['label'])) ? 'mailpn-width-100-percent' : (($mailpn_format == 'half' && !(array_key_exists('type', $input_array) && $input_array['type'] == 'submit') && !(array_key_exists('input', $input_array) && $input_array['input'] == 'button')) ? 'mailpn-width-60-percent' : 'mailpn-width-100-percent')); ?> mailpn-tablet-display-block mailpn-tablet-width-100-percent mailpn-vertical-align-top">
            <div class="mailpn-p-10 <?php echo (array_key_exists('parent', $input_array) && !empty($input_array['parent']) && $input_array['parent'] != 'this') ? 'mailpn-pl-30' : ''; ?>">
              <div class="mailpn-input-field"><?php self::mailpn_input_builder($input_array, $type, $mailpn_id, $disabled); ?></div>
            </div>
          </div>
        </div>
      <?php endif ?>
    <?php
  }

  /**
   * Display wrapper for field values with format control
   * 
   * @param array $input_array The input array containing field configuration
   * @param string $type The type of field (user, post, option)
   * @param int $mailpn_id The ID of the user/post/option
   * @param int $mailpn_meta_array Whether the field is part of a meta array
   * @param int $mailpn_array_index The index in the meta array
   * @param string $mailpn_format The display format ('half' or 'full')
   * @return string Formatted HTML output
   */
  public static function mailpn_input_display_wrapper($input_array, $type, $mailpn_id = 0, $mailpn_meta_array = 0, $mailpn_array_index = 0, $mailpn_format = 'half') {
    ob_start();
    ?>
    <?php if (array_key_exists('section', $input_array) && !empty($input_array['section'])): ?>
      <?php if ($input_array['section'] == 'label'): ?>
            <?php $label_color = !empty($input_array['section_color']) ? $input_array['section_color'] : '#7c3aed'; ?>
            <div class="mailpn-sections-label" style="background: <?php echo esc_attr($label_color); ?>;">
              <span><?php echo wp_kses_post($input_array['label']); ?></span>
            </div>
      <?php elseif ($input_array['section'] == 'start'): ?>
        <?php $section_color = !empty($input_array['section_color']) ? $input_array['section_color'] : ''; ?>
        <div class="mailpn-toggle-wrapper mailpn-section-wrapper mailpn-position-relative <?php echo $section_color ? 'mailpn-section-colored' : ''; ?> <?php echo array_key_exists('class', $input_array) ? esc_attr($input_array['class']) : ''; ?>" id="<?php echo array_key_exists('id', $input_array) ? esc_attr($input_array['id']) : ''; ?>" <?php echo $section_color ? 'style="--mailpn-section-color: ' . esc_attr($section_color) . ';"' : ''; ?>>
          <a href="#" class="mailpn-toggle mailpn-width-100-percent mailpn-text-decoration-none">
            <?php if ($section_color): ?>
              <div class="mailpn-section-header">
                <label class="mailpn-cursor-pointer"><?php echo wp_kses($input_array['label'], MAILPN_KSES); ?></label>
                <i class="material-icons-outlined mailpn-cursor-pointer">add</i>
              </div>
            <?php else: ?>
              <div class="mailpn-display-table mailpn-width-100-percent mailpn-mb-20">
                <div class="mailpn-display-inline-table mailpn-width-90-percent">
                  <label class="mailpn-cursor-pointer mailpn-mb-20 mailpn-color-main-0"><?php echo wp_kses($input_array['label'], MAILPN_KSES); ?></label>
                </div>
                <div class="mailpn-display-inline-table mailpn-width-10-percent mailpn-text-align-right">
                  
                </div>
              </div>
            <?php endif; ?>
          </a>

          <div class="mailpn-content mailpn-pl-10 mailpn-toggle-content mailpn-mb-20 mailpn-display-none-soft">
            <?php if (array_key_exists('description', $input_array) && !empty($input_array['description'])): ?>
              <div class="mailpn-section-info-block mailpn-mb-20">
                <i class="material-icons-outlined mailpn-section-info-icon">info</i>
                <small><?php echo wp_kses_post($input_array['description']); ?></small>
              </div>
            <?php endif ?>
      <?php elseif ($input_array['section'] == 'end'): ?>
          </div>
        </div>
      <?php endif ?>
    <?php else: ?>
      <div class="mailpn-input-wrapper mailpn-mb-10 <?php echo esc_attr($input_array['id']); ?> mailpn-input-display-<?php echo esc_attr($input_array['input']); ?> <?php echo (!empty($input_array['required']) && $input_array['required'] == true) ? 'mailpn-input-field-required' : ''; ?>">
        <?php if (array_key_exists('label', $input_array) && !empty($input_array['label'])): ?>
          <div class="mailpn-display-inline-table <?php echo ($mailpn_format == 'half' ? 'mailpn-width-40-percent' : 'mailpn-width-100-percent'); ?> mailpn-tablet-display-block mailpn-tablet-width-100-percent mailpn-vertical-align-top">
            <div class="mailpn-p-10 <?php echo (array_key_exists('parent', $input_array) && !empty($input_array['parent']) && $input_array['parent'] != 'this') ? 'mailpn-pl-30' : ''; ?>">
              <label class="mailpn-vertical-align-middle mailpn-display-block <?php echo (array_key_exists('description', $input_array) && !empty($input_array['description'])) ? 'mailpn-toggle' : ''; ?>" for="<?php echo esc_attr($input_array['id']); ?>">
                <?php echo wp_kses($input_array['label'], MAILPN_KSES); ?>
                <?php echo (array_key_exists('required', $input_array) && !empty($input_array['required']) && $input_array['required'] == true) ? '<span class="mailpn-tooltip" title="' . esc_html(__('Required field', 'mailpn')) . '">*</span>' : ''; ?>
                <?php echo (array_key_exists('description', $input_array) && !empty($input_array['description'])) ? '<i class="material-icons-outlined mailpn-cursor-pointer mailpn-float-right">add</i>' : ''; ?>
              </label>

              <?php if (array_key_exists('description', $input_array) && !empty($input_array['description'])): ?>
                <div class="mailpn-toggle-content mailpn-display-none-soft">
                  <small><?php echo wp_kses_post(wp_specialchars_decode($input_array['description'])); ?></small>
                </div>
              <?php endif ?>
            </div>
          </div>
        <?php endif; ?>

        <div class="mailpn-display-inline-table <?php echo ((array_key_exists('label', $input_array) && empty($input_array['label'])) ? 'mailpn-width-100-percent' : ($mailpn_format == 'half' ? 'mailpn-width-60-percent' : 'mailpn-width-100-percent')); ?> mailpn-tablet-display-block mailpn-tablet-width-100-percent mailpn-vertical-align-top">
          <div class="mailpn-p-10 <?php echo (array_key_exists('parent', $input_array) && !empty($input_array['parent']) && $input_array['parent'] != 'this') ? 'mailpn-pl-30' : ''; ?>">
            <div class="mailpn-input-field">
              <?php self::mailpn_input_display($input_array, $type, $mailpn_id, $mailpn_meta_array, $mailpn_array_index); ?>
            </div>
          </div>
        </div>
      </div>
    <?php endif; ?>
    <?php
    return ob_get_clean();
  }

  /**
   * Display formatted values of mailpn_input_builder fields in frontend
   * 
   * @param array $mailpn_input The input array containing field configuration
   * @param string $mailpn_type The type of field (user, post, option)
   * @param int $mailpn_id The ID of the user/post/option
   * @param int $mailpn_meta_array Whether the field is part of a meta array
   * @param int $mailpn_array_index The index in the meta array
   * @return string Formatted HTML output of field values
   */
  public static function mailpn_input_display($mailpn_input, $mailpn_type, $mailpn_id = 0, $mailpn_meta_array = 0, $mailpn_array_index = 0) {
    // Get the current value using the new function
    $current_value = self::mailpn_get_field_value($mailpn_input['id'], $mailpn_type, $mailpn_id, $mailpn_meta_array, $mailpn_array_index, $mailpn_input);

    // Start the field value display
    ?>
      <div class="mailpn-field-value">
        <?php
        switch ($mailpn_input['input']) {
          case 'input':
            switch ($mailpn_input['type']) {
              case 'hidden':
                break;
              case 'nonce':
                break;
              case 'file':
                if (!empty($current_value)) {
                  $file_url = wp_get_attachment_url($current_value);
                  ?>
                    <div class="mailpn-file-display">
                      <a href="<?php echo esc_url($file_url); ?>" target="_blank" class="mailpn-file-link">
                        <?php echo esc_html(basename($file_url)); ?>
                      </a>
                    </div>
                  <?php
                } else {
                  echo '<span class="mailpn-no-file">' . esc_html__('No file uploaded', 'mailpn') . '</span>';
                }
                break;

              case 'checkbox':
                ?>
                  <div class="mailpn-checkbox-display">
                    <span class="mailpn-checkbox-status <?php echo $current_value === 'on' ? 'checked' : 'unchecked'; ?>">
                      <?php echo $current_value === 'on' ? esc_html__('Yes', 'mailpn') : esc_html__('No', 'mailpn'); ?>
                    </span>
                  </div>
                <?php
                break;

              case 'radio':
                if (!empty($mailpn_input['radio_options'])) {
                  foreach ($mailpn_input['radio_options'] as $option) {
                    if ($current_value === $option['value']) {
                      ?>
                        <span class="mailpn-radio-selected"><?php echo esc_html($option['label']); ?></span>
                      <?php
                    }
                  }
                }
                break;

              case 'color':
                ?>
                  <div class="mailpn-color-display">
                    <span class="mailpn-color-preview" style="background-color: <?php echo esc_attr($current_value); ?>"></span>
                    <span class="mailpn-color-value"><?php echo esc_html($current_value); ?></span>
                  </div>
                <?php
                break;

              default:
                ?>
                  <span class="mailpn-text-value"><?php echo esc_html($current_value); ?></span>
                <?php
                break;
            }
            break;

          case 'select':
            if (!empty($mailpn_input['options']) && is_array($mailpn_input['options'])) {
              if (array_key_exists('multiple', $mailpn_input) && $mailpn_input['multiple']) {
                // Handle multiple select
                $selected_values = is_array($current_value) ? $current_value : array();
                if (!empty($selected_values)) {
                  ?>
                  <div class="mailpn-select-values mailpn-select-values-column">
                    <?php foreach ($selected_values as $value): ?>
                      <?php if (isset($mailpn_input['options'][$value])): ?>
                        <div class="mailpn-select-value-item"><?php echo esc_html($mailpn_input['options'][$value]); ?></div>
                      <?php endif; ?>
                    <?php endforeach; ?>
                  </div>
                  <?php
                }
              } else {
                // Handle single select
                $current_value = is_scalar($current_value) ? (string)$current_value : '';
                if (isset($mailpn_input['options'][$current_value])) {
                  ?>
                  <span class="mailpn-select-value"><?php echo esc_html($mailpn_input['options'][$current_value]); ?></span>
                  <?php
                }
              }
            }
            break;

          case 'textarea':
            ?>
              <div class="mailpn-textarea-value"><?php echo wp_kses_post(nl2br($current_value)); ?></div>
            <?php
            break;
          case 'image':
            if (!empty($current_value)) {
              $image_ids = is_array($current_value) ? $current_value : explode(',', $current_value);
              ?>
                <div class="mailpn-image-gallery">
                  <?php foreach ($image_ids as $image_id): ?>
                    <div class="mailpn-image-item">
                      <?php echo wp_get_attachment_image($image_id, 'medium'); ?>
                    </div>
                  <?php endforeach; ?>
                </div>
              <?php
            } else {
              ?>
                <span class="mailpn-no-image"><?php esc_html_e('No images uploaded', 'mailpn'); ?></span>
              <?php
            }
            break;
          case 'editor':
            ?>
              <div class="mailpn-editor-content"><?php echo wp_kses_post($current_value); ?></div>
            <?php
            break;
          case 'html':
            if (!empty($mailpn_input['html_content'])) {
              ?>
                <div class="mailpn-html-content"><?php echo wp_kses_post(do_shortcode($mailpn_input['html_content'])); ?></div>
              <?php
            }
            break;
          case 'html_multi':
            switch ($mailpn_type) {
              case 'user':
                $html_multi_fields_length = !empty(get_user_meta($mailpn_id, $mailpn_input['html_multi_fields'][0]['id'], true)) ? count(get_user_meta($mailpn_id, $mailpn_input['html_multi_fields'][0]['id'], true)) : 0;
                break;
              case 'post':
                $html_multi_fields_length = !empty(get_post_meta($mailpn_id, $mailpn_input['html_multi_fields'][0]['id'], true)) ? count(get_post_meta($mailpn_id, $mailpn_input['html_multi_fields'][0]['id'], true)) : 0;
                break;
              case 'option':
                $html_multi_fields_length = !empty(get_option($mailpn_input['html_multi_fields'][0]['id'])) ? count(get_option($mailpn_input['html_multi_fields'][0]['id'])) : 0;
            }

            ?>
              <div class="mailpn-html-multi-content">
                <?php if ($html_multi_fields_length): ?>
                  <?php foreach (range(0, ($html_multi_fields_length - 1)) as $length_index): ?>
                    <div class="mailpn-html-multi-group mailpn-display-table mailpn-width-100-percent">
                      <?php foreach ($mailpn_input['html_multi_fields'] as $index => $html_multi_field): ?>
                          <div class="mailpn-display-inline-table mailpn-width-60-percent">
                            <label><?php echo esc_html($html_multi_field['label']); ?></label>
                          </div>

                          <div class="mailpn-display-inline-table mailpn-width-40-percent">
                            <?php self::mailpn_input_display($html_multi_field, $mailpn_type, $mailpn_id, 1, $length_index); ?>
                          </div>
                      <?php endforeach ?>
                    </div>
                  <?php endforeach ?>
                <?php endif; ?>
              </div>
            <?php
            break;
        }
        ?>
      </div>
    <?php
  }

  public static function mailpn_sanitizer($value, $node = '', $type = '') {
    // Callers pass wp_unslash()-ed request data. Password-type values
    // (SMTP password, API keys) are returned verbatim: text-field
    // sanitization would silently alter secrets. They are never logged
    // or echoed back by the dispatchers, and user passwords are excluded
    // from the generic form-values map before this is reached.
    $node = is_string($node) ? strtolower($node) : '';
    $type = is_string($type) ? strtolower($type) : '';

    if (is_array($value)) {
      $sanitized = [];
      foreach ($value as $key => $item) {
        $sanitized[sanitize_text_field((string) $key)] = self::mailpn_sanitizer($item, $node, $type);
      }
      return $sanitized;
    }

    if (!is_scalar($value) && $value !== null) {
      return '';
    }

    switch ($node) {
      case 'input':
        switch ($type) {
          case 'password':
            return (string) $value;
          case 'email':
            return sanitize_email((string) $value);
          case 'url':
            return sanitize_url((string) $value);
          case 'color':
            $color = sanitize_hex_color((string) $value);
            return $color ? $color : '';
          case 'number':
          case 'range':
            return is_numeric($value) ? $value + 0 : '';
          default:
            return sanitize_text_field((string) $value);
        }
      case 'textarea':
      case 'editor':
        return wp_kses_post((string) $value);
      default:
        return sanitize_text_field((string) $value);
    }
  }
}
