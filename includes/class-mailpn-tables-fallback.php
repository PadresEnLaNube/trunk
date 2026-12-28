<?php
/**
 * BASEPN_Tables fallback for standalone MailPN installs.
 *
 * The Distribution Lists screen (and other PN screens) may render the
 * shared BasePN AJAX table component. MailPN must also work on its own
 * (WordPress.org installs have no BasePN plugin), so when BasePN is not
 * active this file provides a compatible, self-contained implementation
 * of the same static API: instance(), render_wrapper(),
 * render_sortable_th() and render_pagination(). It renders the same
 * markup/classes as BasePN so existing CSS/JS keeps working, and the
 * server-rendered first page stays readable with no JavaScript at all.
 *
 * This file is only loaded lazily, from the screen that needs it and
 * after every plugin has loaded, and only when the real class is
 * missing; when BasePN is active its own class is used untouched and
 * this file is never included (no redeclare risk).
 *
 * @link       padresenlanube.com/
 * @since      1.0.128
 * @package    MAILPN
 * @subpackage MAILPN/includes
 * @author     Padres en la Nube <info@padresenlanube.com>
 */

if (!defined('ABSPATH')) {
  exit;
}

if (!class_exists('BASEPN_Tables')) {

  // phpcs:ignore WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedClassFound -- Compatibility shim: intentionally provides the BasePN component class name when BasePN is not active, guarded by class_exists above.
  class BASEPN_Tables
  {

    /**
     * Singleton instance.
     *
     * @var BASEPN_Tables|null
     */
    private static $instance = null;

    /**
     * Get singleton instance.
     *
     * @return BASEPN_Tables
     */
    public static function instance()
    {
      if (null === self::$instance) {
        self::$instance = new self();
      }
      return self::$instance;
    }

    private function __construct()
    {
    }

    /**
     * Render the full table wrapper with toolbar and containers.
     * Same signature and markup as the BasePN component.
     *
     * @param string $table_id           Unique DOM id for the table wrapper.
     * @param array  $options            columns/filters/searchable/per_page/
     *                                   initial_sort_column/initial_sort_dir/
     *                                   search_placeholder.
     * @param string $toolbar_right_html HTML for the toolbar right section
     *                                   (caller escapes it).
     * @param string $initial_body_html  Pre-rendered <tbody> content
     *                                   (caller escapes it).
     * @param int    $total_items        Total items for initial pagination.
     * @param int    $total_pages        Total pages for initial pagination.
     */
    public static function render_wrapper($table_id, $options = [], $toolbar_right_html = '', $initial_body_html = '', $total_items = 0, $total_pages = 1)
    {
      $options     = is_array($options) ? $options : [];
      $searchable  = isset($options['searchable']) ? (bool) $options['searchable'] : true;
      $columns     = isset($options['columns']) && is_array($options['columns']) ? $options['columns'] : [];
      $filters     = isset($options['filters']) && is_array($options['filters']) ? $options['filters'] : [];
      $per_page    = isset($options['per_page']) ? intval($options['per_page']) : 20;
      $sort_col    = isset($options['initial_sort_column']) ? $options['initial_sort_column'] : '';
      $sort_dir    = isset($options['initial_sort_dir']) && $options['initial_sort_dir'] === 'desc' ? 'desc' : 'asc';
      $search_ph   = isset($options['search_placeholder']) ? $options['search_placeholder'] : __('Search…', 'mailpn');
      $total_items = intval($total_items);
      $total_pages = max(1, intval($total_pages));
      $has_filters = !empty($filters);
      $has_sort    = false;

      foreach ($columns as $col) {
        if (!empty($col['sortable'])) {
          $has_sort = true;
          break;
        }
      }
      ?>
      <div id="<?php echo esc_attr($table_id); ?>" class="basepn-table-wrap"
        data-per-page="<?php echo esc_attr($per_page); ?>"
        data-sort-column="<?php echo esc_attr($sort_col); ?>"
        data-sort-direction="<?php echo esc_attr($sort_dir); ?>"
        data-current-page="1"
        data-total-pages="<?php echo esc_attr($total_pages); ?>"
        data-total-items="<?php echo esc_attr($total_items); ?>">
        <div class="basepn-table-toolbar">
          <div class="basepn-table-toolbar__left">
            <?php if ($has_sort) : ?>
              <button type="button" class="basepn-table-toolbar__icon basepn-table-toolbar__icon--sort" title="<?php esc_attr_e('Sort', 'mailpn'); ?>" aria-label="<?php esc_attr_e('Sort', 'mailpn'); ?>">
                <span class="material-icons-outlined">sort</span>
              </button>
            <?php endif; ?>
            <?php if ($has_filters) : ?>
              <button type="button" class="basepn-table-toolbar__icon basepn-table-toolbar__icon--filter" title="<?php esc_attr_e('Filter', 'mailpn'); ?>" aria-label="<?php esc_attr_e('Filter', 'mailpn'); ?>">
                <span class="material-icons-outlined">filter_list</span>
              </button>
            <?php endif; ?>
            <?php if ($searchable) : ?>
              <button type="button" class="basepn-table-toolbar__icon basepn-table-toolbar__icon--search" title="<?php esc_attr_e('Search', 'mailpn'); ?>" aria-label="<?php esc_attr_e('Search', 'mailpn'); ?>">
                <span class="material-icons-outlined">search</span>
              </button>
            <?php endif; ?>
          </div>
          <div class="basepn-table-toolbar__right">
            <?php
            // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Caller is responsible for escaping toolbar HTML (same contract as the BasePN component).
            echo $toolbar_right_html;
            ?>
          </div>
        </div>
        <div class="basepn-table-drawer-overlay"></div>
        <?php if ($searchable) : ?>
          <div class="basepn-table-drawer basepn-table-drawer--search" role="dialog" aria-modal="true" aria-label="<?php esc_attr_e('Search', 'mailpn'); ?>">
            <div class="basepn-table-drawer__header">
              <span class="basepn-table-drawer__title"><?php esc_html_e('Search', 'mailpn'); ?></span>
              <button type="button" class="basepn-table-drawer__close" title="<?php esc_attr_e('Close', 'mailpn'); ?>" aria-label="<?php esc_attr_e('Close', 'mailpn'); ?>"><span class="material-icons-outlined">close</span></button>
            </div>
            <div class="basepn-table-drawer__body">
              <input type="text" class="basepn-table-drawer__search" aria-label="<?php echo esc_attr($search_ph); ?>" placeholder="<?php echo esc_attr($search_ph); ?>" />
            </div>
          </div>
        <?php endif; ?>
        <?php if ($has_sort) : ?>
          <div class="basepn-table-drawer basepn-table-drawer--sort" role="dialog" aria-modal="true" aria-label="<?php esc_attr_e('Sort', 'mailpn'); ?>">
            <div class="basepn-table-drawer__header">
              <span class="basepn-table-drawer__title"><?php esc_html_e('Sort', 'mailpn'); ?></span>
              <button type="button" class="basepn-table-drawer__close" title="<?php esc_attr_e('Close', 'mailpn'); ?>" aria-label="<?php esc_attr_e('Close', 'mailpn'); ?>"><span class="material-icons-outlined">close</span></button>
            </div>
            <div class="basepn-table-drawer__body">
              <div class="basepn-table-drawer__section">
                <label class="basepn-table-drawer__label" for="<?php echo esc_attr($table_id); ?>-sort-field"><?php esc_html_e('Sort by', 'mailpn'); ?></label>
                <select id="<?php echo esc_attr($table_id); ?>-sort-field" class="basepn-table-drawer__sort-field" aria-label="<?php esc_attr_e('Sort by', 'mailpn'); ?>">
                  <?php foreach ($columns as $col) : ?>
                    <?php if (!empty($col['sortable'])) : ?>
                      <option value="<?php echo esc_attr(isset($col['key']) ? $col['key'] : ''); ?>" <?php selected($sort_col, isset($col['key']) ? $col['key'] : ''); ?>>
                        <?php echo esc_html(isset($col['label']) ? $col['label'] : ''); ?>
                      </option>
                    <?php endif; ?>
                  <?php endforeach; ?>
                </select>
                <button type="button" class="basepn-table-drawer__sort-dir-toggle" data-dir="<?php echo esc_attr($sort_dir); ?>" data-label-asc="<?php esc_attr_e('Ascending', 'mailpn'); ?>" data-label-desc="<?php esc_attr_e('Descending', 'mailpn'); ?>" title="<?php echo esc_attr($sort_dir === 'desc' ? __('Descending', 'mailpn') : __('Ascending', 'mailpn')); ?>">
                  <span class="material-icons-outlined"><?php echo $sort_dir === 'desc' ? 'arrow_downward' : 'arrow_upward'; ?></span>
                  <span class="basepn-table-drawer__sort-dir-label"><?php echo esc_html($sort_dir === 'desc' ? __('Descending', 'mailpn') : __('Ascending', 'mailpn')); ?></span>
                </button>
              </div>
            </div>
          </div>
        <?php endif; ?>
        <?php if ($has_filters) : ?>
          <div class="basepn-table-drawer basepn-table-drawer--filter" role="dialog" aria-modal="true" aria-label="<?php esc_attr_e('Filter', 'mailpn'); ?>">
            <div class="basepn-table-drawer__header">
              <span class="basepn-table-drawer__title"><?php esc_html_e('Filter', 'mailpn'); ?></span>
              <span class="basepn-table-drawer__header-actions">
                <button type="button" class="basepn-table-drawer__clear" title="<?php esc_attr_e('Clear all', 'mailpn'); ?>" aria-label="<?php esc_attr_e('Clear all', 'mailpn'); ?>"><span class="material-icons-outlined">clear_all</span></button>
                <button type="button" class="basepn-table-drawer__close" title="<?php esc_attr_e('Close', 'mailpn'); ?>" aria-label="<?php esc_attr_e('Close', 'mailpn'); ?>"><span class="material-icons-outlined">close</span></button>
              </span>
            </div>
            <div class="basepn-table-drawer__body">
              <?php foreach ($filters as $filter) : ?>
                <div class="basepn-table-drawer__section">
                  <label class="basepn-table-drawer__label"><?php echo esc_html(isset($filter['label']) ? $filter['label'] : ''); ?></label>
                  <select class="basepn-table-drawer__filter-select" aria-label="<?php echo esc_attr(isset($filter['label']) ? $filter['label'] : ''); ?>" data-filter-key="<?php echo esc_attr(isset($filter['key']) ? $filter['key'] : ''); ?>">
                    <?php foreach ((isset($filter['options']) && is_array($filter['options']) ? $filter['options'] : []) as $opt_val => $opt_label) : ?>
                      <option value="<?php echo esc_attr($opt_val); ?>"><?php echo esc_html($opt_label); ?></option>
                    <?php endforeach; ?>
                  </select>
                </div>
              <?php endforeach; ?>
            </div>
          </div>
        <?php endif; ?>
        <div class="basepn-table-container">
          <table class="basepn-table">
            <thead>
              <tr>
                <?php foreach ($columns as $col) : ?>
                  <?php echo self::render_sortable_th(isset($col['key']) ? $col['key'] : '', isset($col['label']) ? $col['label'] : '', $sort_col, $sort_dir, !empty($col['sortable']), isset($col['th_class']) ? $col['th_class'] : ''); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- render_sortable_th() escapes key, label and classes. ?>
                <?php endforeach; ?>
              </tr>
            </thead>
            <tbody>
              <?php
              // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Pre-rendered server HTML, caller escapes it (same contract as the BasePN component).
              echo $initial_body_html;
              ?>
            </tbody>
          </table>
        </div>
        <div class="basepn-table-pagination-wrap">
          <?php echo self::render_pagination(1, $total_pages, $total_items, $per_page); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- render_pagination() escapes its output. ?>
        </div>
        <div class="basepn-table-loading" style="display:none;">
          <?php echo wp_kses_post(MAILPN_Data::mailpn_loader(true)); ?>
        </div>
      </div>
      <?php
    }

    /**
     * Render a single <th> cell with optional sort indicator.
     *
     * @param string $key          Column key.
     * @param string $label        Column display label.
     * @param string $current_sort Currently active sort column.
     * @param string $current_dir  Current sort direction.
     * @param bool   $sortable     Whether this column is sortable.
     * @param string $extra_class  Extra CSS class for <th>.
     * @return string HTML string.
     */
    public static function render_sortable_th($key, $label, $current_sort = '', $current_dir = 'asc', $sortable = true, $extra_class = '')
    {
      $is_sorted = ($current_sort === $key);
      $classes   = 'basepn-table__th';

      if ($sortable) {
        $classes .= ' basepn-table__th--sortable';
      }
      if ($is_sorted) {
        $classes .= ' basepn-table__th--sorted';
      }
      if ($extra_class) {
        $classes .= ' ' . $extra_class;
      }

      $html  = '<th class="' . esc_attr($classes) . '" data-column="' . esc_attr($key) . '">';
      $html .= '<span class="basepn-table__th-label">' . esc_html($label) . '</span>';

      if ($sortable) {
        if ($is_sorted) {
          $icon = ('asc' === $current_dir) ? 'arrow_upward' : 'arrow_downward';
        } else {
          $icon = 'unfold_more';
        }
        $html .= ' <span class="material-icons-outlined basepn-table__sort-indicator">' . esc_html($icon) . '</span>';
      }

      $html .= '</th>';

      return $html;
    }

    /**
     * Render pagination HTML.
     *
     * @param int $current_page Current page number.
     * @param int $total_pages  Total number of pages.
     * @param int $total_items  Total number of items.
     * @param int $per_page     Items per page.
     * @return string HTML string.
     */
    public static function render_pagination($current_page, $total_pages, $total_items, $per_page = 20)
    {
      $current_page = max(1, intval($current_page));
      $total_pages  = max(1, intval($total_pages));
      $total_items  = intval($total_items);
      $per_page     = max(1, intval($per_page));

      if ($total_pages < 2 && $total_items <= $per_page) {
        $info_html = '';
        if ($total_items > 0) {
          /* translators: %d: total number of items */
          $info_html = '<span class="basepn-table-pagination__info">' . sprintf(esc_html__('%d items', 'mailpn'), $total_items) . '</span>';
        }
        return '<div class="basepn-table-pagination">' . $info_html . '</div>';
      }

      $start = (($current_page - 1) * $per_page) + 1;
      $end   = min($current_page * $per_page, $total_items);

      ob_start();
      ?>
      <div class="basepn-table-pagination">
        <span class="basepn-table-pagination__info">
          <?php
          /* translators: 1: start item number, 2: end item number, 3: total number of items */
          printf(esc_html__('Showing %1$d–%2$d of %3$d', 'mailpn'), absint($start), absint($end), absint($total_items));
          ?>
        </span>
        <div class="basepn-table-pagination__btns">
          <button type="button" class="basepn-table-pagination__btn" data-page="1" <?php disabled($current_page, 1); ?>>
            <span class="material-icons-outlined">first_page</span>
          </button>
          <button type="button" class="basepn-table-pagination__btn" data-page="<?php echo esc_attr($current_page - 1); ?>" <?php disabled($current_page, 1); ?>>
            <span class="material-icons-outlined">chevron_left</span>
          </button>
          <?php
          $range_start = max(1, $current_page - 2);
          $range_end   = min($total_pages, $current_page + 2);

          for ($i = $range_start; $i <= $range_end; $i++) :
            $active_class = ($i === $current_page) ? ' basepn-table-pagination__btn--active' : '';
            ?>
            <button type="button" class="basepn-table-pagination__btn basepn-table-pagination__btn--num<?php echo esc_attr($active_class); ?>" data-page="<?php echo esc_attr($i); ?>">
              <?php echo esc_html($i); ?>
            </button>
          <?php endfor; ?>
          <button type="button" class="basepn-table-pagination__btn" data-page="<?php echo esc_attr($current_page + 1); ?>" <?php disabled($current_page, $total_pages); ?>>
            <span class="material-icons-outlined">chevron_right</span>
          </button>
          <button type="button" class="basepn-table-pagination__btn" data-page="<?php echo esc_attr($total_pages); ?>" <?php disabled($current_page, $total_pages); ?>>
            <span class="material-icons-outlined">last_page</span>
          </button>
        </div>
      </div>
      <?php
      return ob_get_clean();
    }
  }
}
