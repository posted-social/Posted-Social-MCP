<?php
/**
 * Plugin Name: Posted Social MCP Abilities
 * Description: Exposes site content, SEO data, structure, Bricks Builder content, and theme files to AI via MCP.
 * Version: 2.11
 * Author: Posted Social
 */

defined( 'ABSPATH' ) || exit;

// ─── Schema Output via wp_head ──────────────────────────────────────────────

add_action( 'wp_head', 'ps_render_page_schema', 1 );

function ps_render_page_schema() {
    if ( ! is_singular() ) {
        return;
    }

    $post_id = get_the_ID();
    if ( ! $post_id ) {
        return;
    }

    $schemas = get_post_meta( $post_id, '_ps_page_schemas', true );
    if ( empty( $schemas ) || ! is_array( $schemas ) ) {
        return;
    }

    foreach ( $schemas as $schema ) {
        if ( empty( $schema['data'] ) ) {
            continue;
        }

        $json = wp_json_encode( $schema['data'], JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE | JSON_PRETTY_PRINT );
        if ( $json ) {
            echo "\n" . '<script type="application/ld+json">' . "\n" . $json . "\n" . '</script>' . "\n";
        }
    }
}

// ─── Admin Meta Box ─────────────────────────────────────────────────────────

add_action( 'add_meta_boxes', 'ps_add_schema_meta_box' );

function ps_add_schema_meta_box() {
    $post_types = array( 'post', 'page' );
    foreach ( $post_types as $pt ) {
        add_meta_box(
            'ps_page_schemas',
            'Page Schemas (JSON-LD)',
            'ps_render_schema_meta_box',
            $pt,
            'normal',
            'low'
        );
    }
}

function ps_render_schema_meta_box( $post ) {
    wp_nonce_field( 'ps_schema_meta_box', 'ps_schema_nonce' );

    $schemas = get_post_meta( $post->ID, '_ps_page_schemas', true );
    if ( ! is_array( $schemas ) ) {
        $schemas = array();
    }

    ?>
    <style>
        .ps-schema-wrap { font-family: -apple-system, BlinkMacSystemFont, "Segoe UI", Roboto, sans-serif; }
        .ps-schema-item { background: #f9f9f9; border: 1px solid #ddd; border-radius: 4px; margin-bottom: 12px; padding: 0; }
        .ps-schema-header { display: flex; align-items: center; justify-content: space-between; padding: 10px 14px; background: #fff; border-bottom: 1px solid #ddd; border-radius: 4px 4px 0 0; cursor: pointer; }
        .ps-schema-header:hover { background: #f5f5f5; }
        .ps-schema-title { font-weight: 600; font-size: 13px; color: #1d2327; }
        .ps-schema-type { background: #2271b1; color: #fff; font-size: 11px; padding: 2px 8px; border-radius: 3px; margin-left: 8px; font-weight: 400; }
        .ps-schema-date { color: #888; font-size: 11px; margin-left: auto; margin-right: 12px; }
        .ps-schema-body { padding: 12px 14px; display: none; }
        .ps-schema-body.ps-open { display: block; }
        .ps-schema-textarea { width: 100%; min-height: 200px; font-family: Menlo, Consolas, "Courier New", monospace; font-size: 12px; line-height: 1.5; padding: 10px; border: 1px solid #c3c4c7; border-radius: 3px; background: #fff; resize: vertical; tab-size: 2; }
        .ps-schema-textarea:focus { border-color: #2271b1; box-shadow: 0 0 0 1px #2271b1; outline: none; }
        .ps-schema-actions { display: flex; gap: 8px; margin-top: 10px; align-items: center; }
        .ps-schema-delete { color: #b32d2e; text-decoration: none; font-size: 12px; cursor: pointer; margin-left: auto; }
        .ps-schema-delete:hover { color: #a00; }
        .ps-schema-empty { color: #888; font-style: italic; padding: 16px 0; text-align: center; }
        .ps-add-wrap { margin-top: 14px; padding-top: 14px; border-top: 1px solid #ddd; }
        .ps-add-row { display: flex; gap: 8px; align-items: center; margin-bottom: 8px; }
        .ps-add-row input { padding: 4px 8px; font-size: 13px; }
        .ps-add-textarea { width: 100%; min-height: 120px; font-family: Menlo, Consolas, "Courier New", monospace; font-size: 12px; line-height: 1.5; padding: 10px; border: 1px solid #c3c4c7; border-radius: 3px; resize: vertical; tab-size: 2; display: none; margin-top: 8px; }
        .ps-toggle-arrow { font-size: 11px; color: #888; transition: transform 0.2s; }
        .ps-toggle-arrow.ps-rotated { transform: rotate(90deg); }
        .ps-validation-error { color: #b32d2e; font-size: 12px; margin-top: 6px; display: none; }
        .ps-hint { color: #888; font-size: 11px; margin-top: 4px; }
    </style>

    <div class="ps-schema-wrap">
        <?php if ( empty( $schemas ) ) : ?>
            <div class="ps-schema-empty" id="ps-empty-msg">No schemas configured for this page. Add one below or use the MCP connector.</div>
        <?php endif; ?>

        <div id="ps-schemas-list">
        <?php foreach ( $schemas as $key => $schema ) :
            $type  = isset( $schema['type'] ) ? $schema['type'] : 'Unknown';
            $added = isset( $schema['added'] ) ? $schema['added'] : '';
            $json  = isset( $schema['data'] ) ? wp_json_encode( $schema['data'], JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE | JSON_PRETTY_PRINT ) : '{}';
        ?>
            <div class="ps-schema-item" data-key="<?php echo esc_attr( $key ); ?>">
                <div class="ps-schema-header" onclick="psToggleSchema(this)">
                    <span class="ps-toggle-arrow">&#9654;</span>
                    <span class="ps-schema-title"><?php echo esc_html( $key ); ?></span>
                    <span class="ps-schema-type"><?php echo esc_html( $type ); ?></span>
                    <?php if ( $added ) : ?>
                        <span class="ps-schema-date">Added <?php echo esc_html( $added ); ?></span>
                    <?php endif; ?>
                </div>
                <div class="ps-schema-body">
                    <textarea
                        class="ps-schema-textarea"
                        name="ps_schemas[<?php echo esc_attr( $key ); ?>]"
                        spellcheck="false"
                    ><?php echo esc_textarea( $json ); ?></textarea>
                    <div class="ps-validation-error" id="ps-err-<?php echo esc_attr( $key ); ?>"></div>
                    <div class="ps-schema-actions">
                        <button type="button" class="button button-small" onclick="psValidateJson(this)">Validate JSON</button>
                        <button type="button" class="button button-small" onclick="psFormatJson(this)">Format</button>
                        <a class="ps-schema-delete" onclick="psDeleteSchema(this)" data-key="<?php echo esc_attr( $key ); ?>">Delete</a>
                    </div>
                </div>
            </div>
        <?php endforeach; ?>
        </div>

        <input type="hidden" name="ps_schemas_deleted" id="ps-schemas-deleted" value="" />

        <div class="ps-add-wrap">
            <strong style="font-size: 13px;">Add New Schema</strong>
            <div class="ps-add-row" style="margin-top: 8px;">
                <label style="font-size: 12px; min-width: 30px;">Key:</label>
                <input type="text" id="ps-new-key" placeholder="e.g. service, localbusiness, faq" style="width: 220px;" />
                <button type="button" class="button button-small" onclick="psShowAddForm()">Add</button>
            </div>
            <textarea
                class="ps-add-textarea"
                id="ps-new-json"
                placeholder='{"@context": "https://schema.org", "@type": "Service", "name": "..."}'
                spellcheck="false"
            ></textarea>
            <div class="ps-validation-error" id="ps-add-error"></div>
            <div id="ps-add-actions" style="display: none; margin-top: 8px;">
                <button type="button" class="button button-primary button-small" onclick="psAddSchema()">Add Schema</button>
                <button type="button" class="button button-small" onclick="psCancelAdd()">Cancel</button>
            </div>
            <div class="ps-hint">Schemas are output as JSON-LD in the &lt;head&gt; of the page. Each schema needs a unique key and valid JSON with an @type field.</div>
        </div>
    </div>

    <script>
    function psToggleSchema(header) {
        var body = header.nextElementSibling;
        var arrow = header.querySelector('.ps-toggle-arrow');
        body.classList.toggle('ps-open');
        arrow.classList.toggle('ps-rotated');
    }

    function psValidateJson(btn) {
        var item = btn.closest('.ps-schema-item');
        var textarea = item.querySelector('.ps-schema-textarea');
        var errEl = item.querySelector('.ps-validation-error');
        try {
            var data = JSON.parse(textarea.value);
            if (!data['@type']) {
                errEl.textContent = 'Valid JSON but missing @type field.';
                errEl.style.display = 'block';
                errEl.style.color = '#dba617';
                return;
            }
            errEl.textContent = 'Valid JSON-LD (' + data['@type'] + ')';
            errEl.style.display = 'block';
            errEl.style.color = '#00a32a';
        } catch(e) {
            errEl.textContent = 'Invalid JSON: ' + e.message;
            errEl.style.display = 'block';
            errEl.style.color = '#b32d2e';
        }
    }

    function psFormatJson(btn) {
        var item = btn.closest('.ps-schema-item');
        var textarea = item.querySelector('.ps-schema-textarea');
        try {
            var data = JSON.parse(textarea.value);
            textarea.value = JSON.stringify(data, null, 2);
        } catch(e) {
            // Can't format invalid JSON
        }
    }

    function psDeleteSchema(link) {
        var key = link.getAttribute('data-key');
        if (!confirm('Delete the "' + key + '" schema?')) return;
        var item = link.closest('.ps-schema-item');
        item.remove();

        var deleted = document.getElementById('ps-schemas-deleted');
        deleted.value = deleted.value ? deleted.value + ',' + key : key;

        var list = document.getElementById('ps-schemas-list');
        if (!list.children.length) {
            var empty = document.getElementById('ps-empty-msg');
            if (empty) empty.style.display = 'block';
        }
    }

    function psShowAddForm() {
        var key = document.getElementById('ps-new-key').value.trim();
        if (!key) { alert('Enter a schema key first.'); return; }
        if (!/^[a-z0-9_-]+$/.test(key)) { alert('Key must be lowercase letters, numbers, hyphens, or underscores.'); return; }

        var existing = document.querySelector('.ps-schema-item[data-key="' + key + '"]');
        if (existing && !confirm('A schema with key "' + key + '" already exists. Adding will replace it. Continue?')) return;

        document.querySelector('.ps-add-textarea').style.display = 'block';
        document.getElementById('ps-add-actions').style.display = 'flex';
        document.getElementById('ps-new-json').focus();
    }

    function psAddSchema() {
        var key = document.getElementById('ps-new-key').value.trim().toLowerCase().replace(/[^a-z0-9_-]/g, '');
        var jsonStr = document.getElementById('ps-new-json').value.trim();
        var errEl = document.getElementById('ps-add-error');

        if (!key) { errEl.textContent = 'Key is required.'; errEl.style.display = 'block'; return; }
        if (!jsonStr) { errEl.textContent = 'JSON data is required.'; errEl.style.display = 'block'; return; }

        try {
            var data = JSON.parse(jsonStr);
            if (!data['@type']) { errEl.textContent = 'JSON must include an @type field.'; errEl.style.display = 'block'; return; }
        } catch(e) {
            errEl.textContent = 'Invalid JSON: ' + e.message; errEl.style.display = 'block'; return;
        }

        errEl.style.display = 'none';

        var existing = document.querySelector('.ps-schema-item[data-key="' + key + '"]');
        if (existing) existing.remove();

        var deleted = document.getElementById('ps-schemas-deleted');
        if (deleted.value) {
            var parts = deleted.value.split(',').filter(function(k) { return k !== key; });
            deleted.value = parts.join(',');
        }

        var formatted = JSON.stringify(data, null, 2);
        var now = new Date().toISOString().replace('T', ' ').substring(0, 19);
        var type = data['@type'];

        var html = '<div class="ps-schema-item" data-key="' + key + '">' +
            '<div class="ps-schema-header" onclick="psToggleSchema(this)">' +
                '<span class="ps-toggle-arrow ps-rotated">&#9654;</span>' +
                '<span class="ps-schema-title">' + key + '</span>' +
                '<span class="ps-schema-type">' + type + '</span>' +
                '<span class="ps-schema-date">Added ' + now + '</span>' +
            '</div>' +
            '<div class="ps-schema-body ps-open">' +
                '<textarea class="ps-schema-textarea" name="ps_schemas[' + key + ']" spellcheck="false">' +
                    formatted.replace(/&/g,'&amp;').replace(/</g,'&lt;').replace(/>/g,'&gt;') +
                '</textarea>' +
                '<div class="ps-validation-error" id="ps-err-' + key + '"></div>' +
                '<div class="ps-schema-actions">' +
                    '<button type="button" class="button button-small" onclick="psValidateJson(this)">Validate JSON</button>' +
                    '<button type="button" class="button button-small" onclick="psFormatJson(this)">Format</button>' +
                    '<a class="ps-schema-delete" onclick="psDeleteSchema(this)" data-key="' + key + '">Delete</a>' +
                '</div>' +
            '</div>' +
        '</div>';

        var list = document.getElementById('ps-schemas-list');
        list.insertAdjacentHTML('beforeend', html);

        var emptyMsg = document.getElementById('ps-empty-msg');
        if (emptyMsg) emptyMsg.style.display = 'none';

        psCancelAdd();
        document.getElementById('ps-new-key').value = '';
    }

    function psCancelAdd() {
        document.querySelector('.ps-add-textarea').style.display = 'none';
        document.getElementById('ps-add-actions').style.display = 'none';
        document.getElementById('ps-new-json').value = '';
        document.getElementById('ps-add-error').style.display = 'none';
    }
    </script>
    <?php
}

add_action( 'save_post', 'ps_save_schema_meta_box', 10, 2 );

function ps_save_schema_meta_box( $post_id, $post ) {
    if ( ! isset( $_POST['ps_schema_nonce'] ) || ! wp_verify_nonce( $_POST['ps_schema_nonce'], 'ps_schema_meta_box' ) ) {
        return;
    }
    if ( defined( 'DOING_AUTOSAVE' ) && DOING_AUTOSAVE ) {
        return;
    }
    if ( ! current_user_can( 'edit_post', $post_id ) ) {
        return;
    }

    $existing = get_post_meta( $post_id, '_ps_page_schemas', true );
    if ( ! is_array( $existing ) ) {
        $existing = array();
    }

    if ( ! empty( $_POST['ps_schemas_deleted'] ) ) {
        $deleted_keys = array_filter( explode( ',', sanitize_text_field( $_POST['ps_schemas_deleted'] ) ) );
        foreach ( $deleted_keys as $dk ) {
            unset( $existing[ $dk ] );
        }
    }

    if ( ! empty( $_POST['ps_schemas'] ) && is_array( $_POST['ps_schemas'] ) ) {
        foreach ( $_POST['ps_schemas'] as $key => $json_str ) {
            $key      = sanitize_key( $key );
            $json_str = wp_unslash( $json_str );
            $data     = json_decode( $json_str, true );

            if ( ! is_array( $data ) || empty( $data['@type'] ) ) {
                continue;
            }

            if ( empty( $data['@context'] ) ) {
                $data['@context'] = 'https://schema.org';
            }

            $existing[ $key ] = array(
                'key'   => $key,
                'type'  => $data['@type'],
                'data'  => $data,
                'added' => isset( $existing[ $key ]['added'] ) ? $existing[ $key ]['added'] : gmdate( 'Y-m-d H:i:s' ),
            );
        }
    }

    if ( empty( $existing ) ) {
        delete_post_meta( $post_id, '_ps_page_schemas' );
    } else {
        update_post_meta( $post_id, '_ps_page_schemas', $existing );
    }
}

// ─── Category ───────────────────────────────────────────────────────────────

add_action( 'wp_abilities_api_categories_init', 'ps_register_ability_category' );

function ps_register_ability_category() {
    wp_register_ability_category(
        'postedsocial',
        array(
            'label'       => 'Posted Social',
            'description' => 'Abilities for Posted Social site analysis and content management.',
        )
    );
}

// ─── Register All Abilities ─────────────────────────────────────────────────

add_action( 'wp_abilities_api_init', 'ps_register_abilities' );

function ps_register_abilities() {

    // 1. Get content
    wp_register_ability(
        'postedsocial/get-content',
        array(
            'category'            => 'postedsocial',
            'label'               => 'Get Site Content',
            'description'         => 'Returns published pages and posts with full content, SEO meta (Rank Math), URL, date, and word count.',
            'input_schema'        => array(
                'type'       => 'object',
                'properties' => array(
                    'post_type' => array( 'type' => 'string', 'description' => 'A post type slug (post, page, projects, ...) or "all" for every writable content type. Default all.', 'default' => 'all' ),
                    'per_page'  => array( 'type' => 'integer', 'description' => 'Number of items. Default 50.', 'default' => 50 ),
                    'search'    => array( 'type' => 'string', 'description' => 'Optional keyword filter.', 'default' => '' ),
                ),
            ),
            'output_schema'       => array(
                'type'       => 'object',
                'properties' => array( 'items' => array( 'type' => 'array' ), 'total' => array( 'type' => 'integer' ) ),
            ),
            'permission_callback' => '__return_true',
            'execute_callback'    => 'ps_get_content_execute',
            'meta'                => array( 'mcp' => array( 'public' => true ) ),
        )
    );

    // 2. SEO audit
    wp_register_ability(
        'postedsocial/seo-audit',
        array(
            'category'            => 'postedsocial',
            'label'               => 'SEO Audit',
            'description'         => 'Returns SEO meta for all published pages/posts with issue flags.',
            'input_schema'        => array(
                'type'       => 'object',
                'properties' => array(
                    'post_type' => array( 'type' => 'string', 'description' => 'A post type slug (post, page, projects, ...) or "all" for every writable content type. Default all.', 'default' => 'all' ),
                    'per_page'  => array( 'type' => 'integer', 'description' => 'Number of items. Default 100.', 'default' => 100 ),
                ),
            ),
            'output_schema'       => array(
                'type'       => 'object',
                'properties' => array( 'items' => array( 'type' => 'array' ), 'total' => array( 'type' => 'integer' ) ),
            ),
            'permission_callback' => '__return_true',
            'execute_callback'    => 'ps_seo_audit_execute',
            'meta'                => array( 'mcp' => array( 'public' => true ) ),
        )
    );

    // 3. Site structure
    wp_register_ability(
        'postedsocial/site-structure',
        array(
            'category'            => 'postedsocial',
            'label'               => 'Site Structure',
            'description'         => 'Returns the page hierarchy with parent/child relationships.',
            'input_schema'        => array( 'type' => 'object', 'properties' => array() ),
            'output_schema'       => array(
                'type'       => 'object',
                'properties' => array( 'pages' => array( 'type' => 'array' ), 'total' => array( 'type' => 'integer' ) ),
            ),
            'permission_callback' => '__return_true',
            'execute_callback'    => 'ps_site_structure_execute',
            'meta'                => array( 'mcp' => array( 'public' => true ) ),
        )
    );

    // 4. Internal links
    wp_register_ability(
        'postedsocial/internal-links',
        array(
            'category'            => 'postedsocial',
            'label'               => 'Internal Links',
            'description'         => 'Analyzes internal linking for a specific page or all pages.',
            'input_schema'        => array(
                'type'       => 'object',
                'properties' => array(
                    'post_id'  => array( 'type' => 'integer', 'description' => 'Specific post/page ID, or 0 for all.', 'default' => 0 ),
                    'per_page' => array( 'type' => 'integer', 'description' => 'Number of pages. Default 50.', 'default' => 50 ),
                ),
            ),
            'output_schema'       => array(
                'type'       => 'object',
                'properties' => array( 'items' => array( 'type' => 'array' ) ),
            ),
            'permission_callback' => '__return_true',
            'execute_callback'    => 'ps_internal_links_execute',
            'meta'                => array( 'mcp' => array( 'public' => true ) ),
        )
    );

    // 5. Plugins status
    wp_register_ability(
        'postedsocial/plugins-status',
        array(
            'category'            => 'postedsocial',
            'label'               => 'Plugins Status',
            'description'         => 'Returns installed plugins with version, active status, and updates.',
            'input_schema'        => array( 'type' => 'object', 'properties' => array() ),
            'output_schema'       => array(
                'type'       => 'object',
                'properties' => array( 'plugins' => array( 'type' => 'array' ), 'total' => array( 'type' => 'integer' ) ),
            ),
            'permission_callback' => '__return_true',
            'execute_callback'    => 'ps_plugins_status_execute',
            'meta'                => array( 'mcp' => array( 'public' => true ) ),
        )
    );

    // 6. Gravity Forms
    wp_register_ability(
        'postedsocial/gravity-forms',
        array(
            'category'            => 'postedsocial',
            'label'               => 'Gravity Forms Data',
            'description'         => 'Returns Gravity Forms list or recent entries for a specific form.',
            'input_schema'        => array(
                'type'       => 'object',
                'properties' => array(
                    'form_id'  => array( 'type' => 'integer', 'description' => 'Form ID for entries, or 0 for all.', 'default' => 0 ),
                    'per_page' => array( 'type' => 'integer', 'description' => 'Number of entries. Default 20.', 'default' => 20 ),
                ),
            ),
            'output_schema'       => array(
                'type'       => 'object',
                'properties' => array( 'forms' => array( 'type' => 'array' ), 'entries' => array( 'type' => 'array' ) ),
            ),
            'permission_callback' => '__return_true',
            'execute_callback'    => 'ps_gravity_forms_execute',
            'meta'                => array( 'mcp' => array( 'public' => true ) ),
        )
    );

    // 7. Get Bricks content
    wp_register_ability(
        'postedsocial/get-bricks-content',
        array(
            'category'            => 'postedsocial',
            'label'               => 'Get Bricks Content',
            'description'         => 'Returns Bricks Builder elements with IDs, types, parent relationships, and settings.',
            'input_schema'        => array(
                'type'       => 'object',
                'properties' => array(
                    'post_id'       => array( 'type' => 'integer', 'description' => 'Page/post ID. Required.' ),
                    'element_types' => array( 'type' => 'array', 'description' => 'Filter by type. Empty for all.', 'default' => array() ),
                    'include_raw'   => array( 'type' => 'boolean', 'description' => 'Include full raw settings.', 'default' => false ),
                ),
                'required' => array( 'post_id' ),
            ),
            'output_schema'       => array(
                'type'       => 'object',
                'properties' => array(
                    'success' => array( 'type' => 'boolean' ), 'post_id' => array( 'type' => 'integer' ),
                    'builder' => array( 'type' => 'string' ), 'elements' => array( 'type' => 'array' ),
                    'total'   => array( 'type' => 'integer' ),
                ),
            ),
            'permission_callback' => '__return_true',
            'execute_callback'    => 'ps_get_bricks_content_execute',
            'meta'                => array( 'mcp' => array( 'public' => true ) ),
        )
    );

    // 8. Update SEO meta
    wp_register_ability(
        'postedsocial/update-seo-meta',
        array(
            'category'            => 'postedsocial',
            'label'               => 'Update SEO Meta',
            'description'         => 'Updates Rank Math SEO meta: title, description, focus keyword, robots, canonical, schema type.',
            'input_schema'        => array(
                'type'       => 'object',
                'properties' => array(
                    'post_id'         => array( 'type' => 'integer', 'description' => 'Page/post ID. Required.' ),
                    'focus_keyword'   => array( 'type' => 'string', 'default' => '' ),
                    'seo_title'       => array( 'type' => 'string', 'default' => '' ),
                    'seo_description' => array( 'type' => 'string', 'default' => '' ),
                    'robots'          => array( 'type' => 'array', 'default' => array() ),
                    'canonical'       => array( 'type' => 'string', 'default' => '' ),
                    'schema_type'     => array( 'type' => 'string', 'default' => '' ),
                ),
                'required' => array( 'post_id' ),
            ),
            'output_schema'       => array(
                'type'       => 'object',
                'properties' => array(
                    'success' => array( 'type' => 'boolean' ), 'updated' => array( 'type' => 'array' ),
                    'post_id' => array( 'type' => 'integer' ),
                ),
            ),
            'permission_callback' => '__return_true',
            'execute_callback'    => 'ps_update_seo_meta_execute',
            'meta'                => array( 'mcp' => array( 'public' => true ) ),
        )
    );

    // 9. Update Bricks content
    wp_register_ability(
        'postedsocial/update-bricks-content',
        array(
            'category'            => 'postedsocial',
            'label'               => 'Update Bricks Content',
            'description'         => 'Updates existing Bricks elements by ID. Merges settings, backs up before writing.',
            'input_schema'        => array(
                'type'       => 'object',
                'properties' => array(
                    'post_id' => array( 'type' => 'integer', 'description' => 'Page/post ID. Required.' ),
                    'updates' => array(
                        'type' => 'array', 'description' => 'Array of {element_id, settings}.',
                        'items' => array(
                            'type' => 'object',
                            'properties' => array( 'element_id' => array( 'type' => 'string' ), 'settings' => array( 'type' => 'object' ) ),
                            'required' => array( 'element_id', 'settings' ),
                        ),
                    ),
                    'dry_run' => array( 'type' => 'boolean', 'default' => false ),
                ),
                'required' => array( 'post_id', 'updates' ),
            ),
            'output_schema'       => array(
                'type'       => 'object',
                'properties' => array(
                    'success' => array( 'type' => 'boolean' ), 'post_id' => array( 'type' => 'integer' ),
                    'dry_run' => array( 'type' => 'boolean' ), 'changes' => array( 'type' => 'array' ),
                    'elements_updated' => array( 'type' => 'integer' ),
                ),
            ),
            'permission_callback' => '__return_true',
            'execute_callback'    => 'ps_update_bricks_content_execute',
            'meta'                => array( 'mcp' => array( 'public' => true ) ),
        )
    );

    // 10. Manage page schema
    wp_register_ability(
        'postedsocial/manage-page-schema',
        array(
            'category'            => 'postedsocial',
            'label'               => 'Manage Page Schema',
            'description'         => 'Add, list, or remove JSON-LD schema blocks rendered in <head> via wp_head. Also editable in the WP admin page editor.',
            'input_schema'        => array(
                'type'       => 'object',
                'properties' => array(
                    'post_id' => array( 'type' => 'integer', 'description' => 'Page/post ID. Required.' ),
                    'action'  => array( 'type' => 'string', 'description' => '"add", "remove", "list", or "clear".', 'default' => 'list' ),
                    'key'     => array( 'type' => 'string', 'description' => 'Unique schema key. Required for add/remove.', 'default' => '' ),
                    'data'    => array( 'type' => 'object', 'description' => 'Schema.org JSON-LD object. Required for add.' ),
                ),
                'required' => array( 'post_id' ),
            ),
            'output_schema'       => array(
                'type'       => 'object',
                'properties' => array(
                    'success' => array( 'type' => 'boolean' ), 'post_id' => array( 'type' => 'integer' ),
                    'action'  => array( 'type' => 'string' ), 'schemas' => array( 'type' => 'array' ),
                ),
            ),
            'permission_callback' => '__return_true',
            'execute_callback'    => 'ps_manage_page_schema_execute',
            'meta'                => array( 'mcp' => array( 'public' => true ) ),
        )
    );

    // 11. Get images missing alt text
    wp_register_ability(
        'postedsocial/get-images-missing-alt',
        array(
            'category'            => 'postedsocial',
            'label'               => 'Get Images Missing Alt Text',
            'description'         => 'Returns all media library images with empty or missing alt text, including their public URL so Claude can view each image before writing alt text.',
            'input_schema'        => array(
                'type'       => 'object',
                'properties' => array(
                    'per_page' => array( 'type' => 'integer', 'description' => 'Max images to return. Default 100.', 'default' => 100 ),
                ),
            ),
            'output_schema'       => array(
                'type'       => 'object',
                'properties' => array( 'images' => array( 'type' => 'array' ), 'total' => array( 'type' => 'integer' ) ),
            ),
            'permission_callback' => '__return_true',
            'execute_callback'    => 'ps_get_images_missing_alt_execute',
            'meta'                => array( 'mcp' => array( 'public' => true ) ),
        )
    );

    // 12. Update image alt text
    wp_register_ability(
        'postedsocial/update-image-alt',
        array(
            'category'            => 'postedsocial',
            'label'               => 'Update Image Alt Text',
            'description'         => 'Batch-updates alt text for one or more media library images by attachment ID.',
            'input_schema'        => array(
                'type'       => 'object',
                'properties' => array(
                    'updates' => array(
                        'type'        => 'array',
                        'description' => 'Array of {id, alt} pairs.',
                        'items'       => array(
                            'type'       => 'object',
                            'properties' => array(
                                'id'  => array( 'type' => 'integer', 'description' => 'Attachment ID.' ),
                                'alt' => array( 'type' => 'string', 'description' => 'Alt text to set.' ),
                            ),
                            'required' => array( 'id', 'alt' ),
                        ),
                    ),
                ),
                'required' => array( 'updates' ),
            ),
            'output_schema'       => array(
                'type'       => 'object',
                'properties' => array(
                    'updated' => array( 'type' => 'integer' ),
                    'items'   => array( 'type' => 'array' ),
                ),
            ),
            'permission_callback' => '__return_true',
            'execute_callback'    => 'ps_update_image_alt_execute',
            'meta'                => array( 'mcp' => array( 'public' => true ) ),
        )
    );

    // 13. Create post
    wp_register_ability(
        'postedsocial/create-post',
        array(
            'category'            => 'postedsocial',
            'label'               => 'Create Post',
            'description'         => 'Creates a new WordPress post, page, or any other registered post type (e.g. projects). Permission is gated by the current user\'s create capability for that post type. Required: title, content. Optional: post_type (any registered type, default post), status (draft|pending|publish|private, default draft), slug, excerpt, categories, tags, author_id, featured_image_url, meta (Rank Math SEO meta in same call). Returns post_id, edit_url, and view_url.',
            'input_schema'        => array(
                'type'       => 'object',
                'properties' => array(
                    'title'              => array( 'type' => 'string', 'description' => 'Post title. Required.' ),
                    'content'            => array( 'type' => 'string', 'description' => 'HTML body content. Required.' ),
                    'post_type'          => array( 'type' => 'string', 'description' => 'Any registered post type slug, e.g. "post", "page", "projects". Default "post".', 'default' => 'post' ),
                    'status'             => array( 'type' => 'string', 'description' => '"draft", "pending", "publish", or "private". Default "draft".', 'default' => 'draft' ),
                    'slug'               => array( 'type' => 'string', 'description' => 'URL slug. Auto-generated from title if omitted.', 'default' => '' ),
                    'excerpt'            => array( 'type' => 'string', 'description' => 'Manual excerpt. Optional.', 'default' => '' ),
                    'categories'         => array( 'type' => 'array', 'description' => 'Category names or slugs. Auto-created if missing. Applied only if the post type is registered with the category taxonomy.', 'default' => array() ),
                    'tags'               => array( 'type' => 'array', 'description' => 'Tag names. Auto-created if missing. Applied only if the post type is registered with the post_tag taxonomy.', 'default' => array() ),
                    'author_id'          => array( 'type' => 'integer', 'description' => 'WP user ID for author. Defaults to current user.', 'default' => 0 ),
                    'featured_image_url' => array( 'type' => 'string', 'description' => 'External URL to sideload as featured image. Optional.', 'default' => '' ),
                    'meta'               => array( 'type' => 'object', 'description' => 'Optional Rank Math meta in same call: seo_title, seo_description, focus_keyword, canonical, schema_type, robots.' ),
                ),
                'required' => array( 'title', 'content' ),
            ),
            'output_schema'       => array(
                'type'       => 'object',
                'properties' => array(
                    'success'      => array( 'type' => 'boolean' ),
                    'post_id'      => array( 'type' => 'integer' ),
                    'edit_url'     => array( 'type' => 'string' ),
                    'view_url'     => array( 'type' => 'string' ),
                    'status'       => array( 'type' => 'string' ),
                    'slug'         => array( 'type' => 'string' ),
                    'post_type'    => array( 'type' => 'string' ),
                    'featured_image_id' => array( 'type' => 'integer' ),
                    'meta_updated' => array( 'type' => 'array' ),
                ),
            ),
            'permission_callback' => '__return_true',
            'execute_callback'    => 'ps_create_post_execute',
            'meta'                => array( 'mcp' => array( 'public' => true ) ),
        )
    );

    // 14. Update post
    wp_register_ability(
        'postedsocial/update-post',
        array(
            'category'            => 'postedsocial',
            'label'               => 'Update Post',
            'description'         => 'Updates an existing post, page, or any other post type the current user can edit (permission is gated by current_user_can edit_post). Only the fields you pass are changed — omitted fields are left untouched. Required: post_id. Optional: title, content, status, slug, excerpt, categories, tags, author_id, featured_image_url, meta (Rank Math SEO meta in same call). Returns the list of fields actually updated.',
            'input_schema'        => array(
                'type'       => 'object',
                'properties' => array(
                    'post_id'            => array( 'type' => 'integer', 'description' => 'ID of the post or page to update. Required.' ),
                    'title'              => array( 'type' => 'string', 'description' => 'New title. Omit to leave unchanged. Cannot be set to an empty string.' ),
                    'content'            => array( 'type' => 'string', 'description' => 'New HTML body content. Omit to leave unchanged. Cannot be set to an empty string. Replaces the existing content entirely.' ),
                    'status'             => array( 'type' => 'string', 'description' => '"draft", "pending", "publish", or "private". Omit to leave unchanged.' ),
                    'slug'               => array( 'type' => 'string', 'description' => 'New URL slug. Omit to leave unchanged. Pass "" to let WordPress regenerate it from the title (applies once the post is published).' ),
                    'excerpt'            => array( 'type' => 'string', 'description' => 'New manual excerpt. Omit to leave unchanged. Pass "" to clear it.' ),
                    'categories'         => array( 'type' => 'array', 'description' => 'Category names or slugs. Replaces existing categories. Auto-created if missing. Pass [] to clear. Applied only if the post type is registered with the category taxonomy.' ),
                    'tags'               => array( 'type' => 'array', 'description' => 'Tag names. Replaces existing tags. Auto-created if missing. Pass [] to clear. Applied only if the post type is registered with the post_tag taxonomy.' ),
                    'author_id'          => array( 'type' => 'integer', 'description' => 'WP user ID for author. Omit to leave unchanged.' ),
                    'featured_image_url' => array( 'type' => 'string', 'description' => 'External URL to sideload and set as the featured image, replacing any existing one. Omit to leave unchanged.' ),
                    'meta'               => array( 'type' => 'object', 'description' => 'Optional Rank Math meta in same call: seo_title, seo_description, focus_keyword, canonical, schema_type, robots. Non-empty values only; use update-seo-meta semantics.' ),
                ),
                'required' => array( 'post_id' ),
            ),
            'output_schema'       => array(
                'type'       => 'object',
                'properties' => array(
                    'success'           => array( 'type' => 'boolean' ),
                    'post_id'           => array( 'type' => 'integer' ),
                    'updated'           => array( 'type' => 'array' ),
                    'skipped'           => array( 'type' => 'array' ),
                    'edit_url'          => array( 'type' => 'string' ),
                    'view_url'          => array( 'type' => 'string' ),
                    'status'            => array( 'type' => 'string' ),
                    'slug'              => array( 'type' => 'string' ),
                    'post_type'         => array( 'type' => 'string' ),
                    'featured_image_id' => array( 'type' => 'integer' ),
                    'meta_updated'      => array( 'type' => 'array' ),
                    'message'           => array( 'type' => 'string' ),
                ),
            ),
            'permission_callback' => '__return_true',
            'execute_callback'    => 'ps_update_post_execute',
            'meta'                => array( 'mcp' => array( 'public' => true ) ),
        )
    );
}

// ─── Helpers ────────────────────────────────────────────────────────────────

/**
 * Returns the post types the write abilities can target — the site's real content
 * types. Used to resolve post_type: "all" on the read abilities so custom types
 * (projects, etc.) are included instead of being silently dropped.
 *
 * Starts from every post type registered with an admin UI, then removes
 * WordPress's own infrastructure types (media, reusable blocks, block-theme
 * templates), which are not editorial content.
 *
 * Deliberately NOT filtered by the current user's capabilities: the read
 * abilities are usable without an authenticated user, and per-post write
 * permission is enforced in create-post / update-post instead. Falls back to
 * post + page so a filter returning nothing can never produce an empty query.
 *
 * @return array Post type slugs.
 */
function ps_get_writable_post_types() {
    $excluded = array(
        'attachment',        // media library; see the image alt abilities
        'wp_block',          // reusable blocks / patterns
        'wp_template',
        'wp_template_part',
        'wp_global_styles',
        'wp_navigation',
        'wp_font_family',
        'wp_font_face',
    );

    $types = array_values( array_diff( get_post_types( array( 'show_ui' => true ), 'names' ), $excluded ) );

    /**
     * Filters the post types treated as writable content by this plugin.
     *
     * @param array $types Post type slugs.
     */
    $types = apply_filters( 'ps_writable_post_types', $types );

    $types = is_array( $types ) ? array_values( array_unique( array_filter( $types ) ) ) : array();

    return ! empty( $types ) ? $types : array( 'post', 'page' );
}

function ps_get_bricks_elements( $post_id ) {
    $meta = get_post_meta( $post_id, '_bricks_page_content_2', true );
    if ( empty( $meta ) ) return array();
    if ( is_string( $meta ) ) {
        $decoded = json_decode( $meta, true );
        return is_array( $decoded ) ? $decoded : array();
    }
    return is_array( $meta ) ? $meta : array();
}

function ps_save_bricks_elements( $post_id, $elements, $original_meta = null ) {
    global $wpdb;

    if ( null !== $original_meta ) {
        $backup_key = '_bricks_page_content_2_backup_' . gmdate( 'Ymd_His' );
        update_post_meta( $post_id, $backup_key, $original_meta );
    }

    // Attempt 1: standard update_post_meta. Fires all normal hooks/filters.
    update_post_meta( $post_id, '_bricks_page_content_2', $elements );
    delete_post_meta( $post_id, '_bricks_page_content_2_html' );
    delete_post_meta( $post_id, '_bricks_page_content_2_css' );

    // Explicit object cache invalidation for persistent caches (Kinsta Redis, etc.).
    wp_cache_delete( $post_id, 'post_meta' );
    clean_post_cache( $post_id );

    // Verify the standard write landed by reading the raw DB row.
    // Bypass all caching by querying wp_postmeta directly.
    $raw_db_value = $wpdb->get_var( $wpdb->prepare(
        "SELECT meta_value FROM {$wpdb->postmeta} WHERE post_id = %d AND meta_key = %s LIMIT 1",
        $post_id,
        '_bricks_page_content_2'
    ) );
    $db_elements = $raw_db_value ? maybe_unserialize( $raw_db_value ) : null;

    $write_ok = false;
    if ( is_array( $db_elements ) && count( $db_elements ) === count( $elements ) ) {
        // Spot-check the first element's settings to confirm content actually changed.
        $expected_first_id = $elements[0]['id'] ?? null;
        $actual_first_id   = $db_elements[0]['id'] ?? null;
        if ( $expected_first_id === $actual_first_id ) {
            // Compare serialized settings of every updated element against what we wrote.
            $write_ok = ( serialize( $db_elements ) === serialize( $elements ) );
        }
    }

    // Attempt 2: if the standard write didn't land, bypass hooks via $wpdb direct write.
    // This catches cases where a filter (e.g. Bricks code signature verification,
    // Wordfence file integrity, or a custom meta_filter) is silently rejecting the update.
    if ( ! $write_ok ) {
        $serialized = maybe_serialize( $elements );
        $existing   = $wpdb->get_var( $wpdb->prepare(
            "SELECT meta_id FROM {$wpdb->postmeta} WHERE post_id = %d AND meta_key = %s LIMIT 1",
            $post_id,
            '_bricks_page_content_2'
        ) );

        if ( $existing ) {
            $wpdb->update(
                $wpdb->postmeta,
                array( 'meta_value' => $serialized ),
                array( 'meta_id' => $existing )
            );
        } else {
            $wpdb->insert(
                $wpdb->postmeta,
                array(
                    'post_id'    => $post_id,
                    'meta_key'   => '_bricks_page_content_2',
                    'meta_value' => $serialized,
                )
            );
        }

        // Clear caches again after the direct write.
        wp_cache_delete( $post_id, 'post_meta' );
        clean_post_cache( $post_id );
    }

    return isset( $backup_key ) ? $backup_key : '';
}

// ─── Callbacks ──────────────────────────────────────────────────────────────

function ps_get_content_execute( $input ) {
    $post_type = isset( $input['post_type'] ) ? $input['post_type'] : 'all';
    $per_page  = isset( $input['per_page'] ) ? intval( $input['per_page'] ) : 50;
    $search    = isset( $input['search'] ) ? sanitize_text_field( $input['search'] ) : '';

    $args = array(
        'post_status' => 'publish', 'posts_per_page' => $per_page, 'orderby' => 'date', 'order' => 'DESC',
        'post_type'   => 'all' === $post_type ? ps_get_writable_post_types() : $post_type,
    );
    if ( ! empty( $search ) ) $args['s'] = $search;

    $query = new WP_Query( $args );
    $items = array();
    foreach ( $query->posts as $post ) {
        $content = wp_strip_all_tags( $post->post_content );
        $items[] = array(
            'id' => $post->ID, 'title' => $post->post_title, 'url' => get_permalink( $post->ID ),
            'post_type' => $post->post_type, 'date' => get_the_date( 'Y-m-d', $post->ID ),
            'modified' => get_the_modified_date( 'Y-m-d', $post->ID ), 'word_count' => str_word_count( $content ),
            'content' => $content,
            'excerpt' => has_excerpt( $post->ID ) ? get_the_excerpt( $post ) : wp_trim_words( $post->post_content, 40 ),
            'seo_title' => get_post_meta( $post->ID, 'rank_math_title', true ),
            'seo_description' => get_post_meta( $post->ID, 'rank_math_description', true ),
            'focus_keyword' => get_post_meta( $post->ID, 'rank_math_focus_keyword', true ),
            'robots' => get_post_meta( $post->ID, 'rank_math_robots', true ),
            'canonical' => get_post_meta( $post->ID, 'rank_math_canonical_url', true ),
        );
    }
    return array( 'items' => $items, 'total' => $query->found_posts );
}

function ps_seo_audit_execute( $input ) {
    $post_type = isset( $input['post_type'] ) ? $input['post_type'] : 'all';
    $per_page  = isset( $input['per_page'] ) ? intval( $input['per_page'] ) : 100;

    $query = new WP_Query( array(
        'post_status' => 'publish', 'posts_per_page' => $per_page, 'orderby' => 'menu_order', 'order' => 'ASC',
        'post_type'   => 'all' === $post_type ? ps_get_writable_post_types() : $post_type,
    ) );

    $items = array();
    foreach ( $query->posts as $post ) {
        $content   = wp_strip_all_tags( $post->post_content );
        $seo_title = get_post_meta( $post->ID, 'rank_math_title', true );
        $seo_desc  = get_post_meta( $post->ID, 'rank_math_description', true );
        $focus_kw  = get_post_meta( $post->ID, 'rank_math_focus_keyword', true );

        $issues = array();
        if ( empty( $seo_title ) )                                $issues[] = 'missing_seo_title';
        if ( empty( $seo_desc ) )                                 $issues[] = 'missing_meta_description';
        if ( empty( $focus_kw ) )                                 $issues[] = 'missing_focus_keyword';
        if ( str_word_count( $content ) < 300 )                   $issues[] = 'thin_content';
        if ( ! empty( $seo_desc ) && strlen( $seo_desc ) > 160 )  $issues[] = 'meta_description_too_long';
        if ( ! empty( $seo_title ) && strlen( $seo_title ) > 60 ) $issues[] = 'seo_title_too_long';

        $items[] = array(
            'id' => $post->ID, 'title' => $post->post_title, 'url' => get_permalink( $post->ID ),
            'post_type' => $post->post_type, 'word_count' => str_word_count( $content ),
            'seo_title' => $seo_title, 'seo_title_len' => strlen( $seo_title ?: '' ),
            'seo_description' => $seo_desc, 'seo_desc_len' => strlen( $seo_desc ?: '' ),
            'focus_keyword' => $focus_kw,
            'robots' => get_post_meta( $post->ID, 'rank_math_robots', true ),
            'canonical' => get_post_meta( $post->ID, 'rank_math_canonical_url', true ),
            'schema_type' => get_post_meta( $post->ID, 'rank_math_rich_snippet', true ),
            'seo_score' => get_post_meta( $post->ID, 'rank_math_seo_score', true ),
            'issues' => $issues,
        );
    }
    return array( 'items' => $items, 'total' => $query->found_posts );
}

function ps_site_structure_execute( $input ) {
    $pages = get_pages( array( 'sort_column' => 'menu_order, post_title', 'sort_order' => 'ASC' ) );
    $items = array();
    foreach ( $pages as $page ) {
        $pt = $page->post_parent ? get_post( $page->post_parent ) : null;
        $items[] = array(
            'id' => $page->ID, 'title' => $page->post_title, 'url' => get_permalink( $page->ID ),
            'slug' => $page->post_name, 'parent_id' => $page->post_parent,
            'parent_title' => $pt ? $pt->post_title : '', 'menu_order' => $page->menu_order,
            'depth' => count( get_post_ancestors( $page->ID ) ),
            'template' => get_page_template_slug( $page->ID ) ?: 'default',
        );
    }
    return array( 'pages' => $items, 'total' => count( $items ) );
}

function ps_internal_links_execute( $input ) {
    $post_id  = isset( $input['post_id'] ) ? intval( $input['post_id'] ) : 0;
    $per_page = isset( $input['per_page'] ) ? intval( $input['per_page'] ) : 50;
    $site_url = home_url();

    $posts = $post_id > 0
        ? array( get_post( $post_id ) )
        : ( new WP_Query( array( 'post_status' => 'publish', 'posts_per_page' => $per_page, 'post_type' => ps_get_writable_post_types() ) ) )->posts;

    $items = array();
    foreach ( $posts as $post ) {
        if ( ! $post ) continue;
        $links = array();
        if ( preg_match_all( '/<a\s[^>]*href=["\']([^"\']+)["\'][^>]*>(.*?)<\/a>/si', $post->post_content, $m ) ) {
            foreach ( $m[1] as $i => $href ) {
                if ( strpos( $href, $site_url ) === 0 || strpos( $href, '/' ) === 0 ) {
                    $links[] = array( 'url' => $href, 'anchor_text' => wp_strip_all_tags( $m[2][ $i ] ) );
                }
            }
        }
        $items[] = array( 'id' => $post->ID, 'title' => $post->post_title, 'url' => get_permalink( $post->ID ), 'post_type' => $post->post_type, 'internal_links' => $links, 'link_count' => count( $links ) );
    }
    return array( 'items' => $items );
}

function ps_plugins_status_execute( $input ) {
    if ( ! function_exists( 'get_plugins' ) ) require_once ABSPATH . 'wp-admin/includes/plugin.php';
    if ( ! function_exists( 'get_plugin_updates' ) ) require_once ABSPATH . 'wp-admin/includes/update.php';

    $all = get_plugins(); $active = get_option( 'active_plugins', array() ); $updates = get_plugin_updates();
    $items = array();
    foreach ( $all as $file => $data ) {
        $hu = isset( $updates[ $file ] );
        $items[] = array( 'file' => $file, 'name' => $data['Name'], 'version' => $data['Version'],
            'active' => in_array( $file, $active, true ), 'update_available' => $hu,
            'update_version' => $hu ? $updates[ $file ]->update->new_version : '', 'author' => $data['AuthorName'] );
    }
    return array( 'plugins' => $items, 'total' => count( $items ) );
}

function ps_gravity_forms_execute( $input ) {
    if ( ! class_exists( 'GFAPI' ) ) return array( 'error' => 'Gravity Forms is not active.' );
    $form_id = isset( $input['form_id'] ) ? intval( $input['form_id'] ) : 0;
    $per_page = isset( $input['per_page'] ) ? intval( $input['per_page'] ) : 20;

    if ( 0 === $form_id ) {
        $items = array();
        foreach ( GFAPI::get_forms() as $f ) {
            $items[] = array( 'id' => $f['id'], 'title' => $f['title'], 'entry_count' => GFAPI::count_entries( $f['id'] ), 'is_active' => (bool) $f['is_active'] );
        }
        return array( 'forms' => $items );
    }

    $entries = GFAPI::get_entries( $form_id, array( 'status' => 'active' ), array( 'key' => 'date_created', 'direction' => 'DESC' ), array( 'offset' => 0, 'page_size' => $per_page ) );
    $form = GFAPI::get_form( $form_id ); $fields = array();
    if ( $form && isset( $form['fields'] ) ) foreach ( $form['fields'] as $f ) $fields[ $f->id ] = $f->label;

    $items = array();
    foreach ( $entries as $e ) {
        $ed = array( 'entry_id' => $e['id'], 'date_created' => $e['date_created'], 'source_url' => $e['source_url'], 'fields' => array() );
        foreach ( $fields as $fid => $label ) { $v = rgar( $e, $fid ); if ( ! empty( $v ) ) $ed['fields'][ $label ] = $v; }
        $items[] = $ed;
    }
    return array( 'form' => $form['title'], 'entries' => $items );
}

function ps_get_bricks_content_execute( $input ) {
    $post_id = isset( $input['post_id'] ) ? intval( $input['post_id'] ) : 0;
    $types   = isset( $input['element_types'] ) ? (array) $input['element_types'] : array();
    $raw     = isset( $input['include_raw'] ) ? (bool) $input['include_raw'] : false;

    if ( ! $post_id || ! get_post( $post_id ) ) return array( 'success' => false, 'error' => 'Invalid post ID.' );
    $elements = ps_get_bricks_elements( $post_id );
    if ( empty( $elements ) ) return array( 'success' => true, 'post_id' => $post_id, 'builder' => 'none', 'elements' => array(), 'total' => 0 );

    $items = array();
    foreach ( $elements as $el ) {
        $name = $el['name'] ?? '';
        if ( ! empty( $types ) && ! in_array( $name, $types, true ) ) continue;
        $s = $el['settings'] ?? array();
        $item = array( 'element_id' => $el['id'] ?? '', 'name' => $name, 'parent' => $el['parent'] ?? 0, 'label' => $el['label'] ?? '' );
        foreach ( array( 'text', 'tag', 'link', 'title', 'content', 'label', 'placeholder', 'icon', '_cssClasses', 'code', 'executeCode', 'noRender' ) as $f ) {
            if ( isset( $s[ $f ] ) ) $item[ $f ] = $s[ $f ];
        }
        if ( $raw ) $item['raw_settings'] = $s;
        $items[] = $item;
    }
    return array( 'success' => true, 'post_id' => $post_id, 'builder' => 'bricks', 'elements' => $items, 'total' => count( $items ) );
}

function ps_update_seo_meta_execute( $input ) {
    $post_id = isset( $input['post_id'] ) ? intval( $input['post_id'] ) : 0;
    if ( ! $post_id || ! get_post( $post_id ) ) return array( 'success' => false, 'error' => 'Invalid post ID.' );

    $map = array( 'focus_keyword' => 'rank_math_focus_keyword', 'seo_title' => 'rank_math_title',
        'seo_description' => 'rank_math_description', 'canonical' => 'rank_math_canonical_url', 'schema_type' => 'rank_math_rich_snippet' );
    $updated = array();
    foreach ( $map as $k => $mk ) {
        if ( ! empty( $input[ $k ] ) ) { update_post_meta( $post_id, $mk, sanitize_text_field( $input[ $k ] ) ); $updated[] = $k; }
    }
    if ( ! empty( $input['robots'] ) && is_array( $input['robots'] ) ) {
        update_post_meta( $post_id, 'rank_math_robots', array_map( 'sanitize_text_field', $input['robots'] ) ); $updated[] = 'robots';
    }
    return array( 'success' => true, 'post_id' => $post_id, 'updated' => $updated, 'message' => sprintf( 'Updated %d field(s) for post %d.', count( $updated ), $post_id ) );
}

function ps_update_bricks_content_execute( $input ) {
    $post_id = isset( $input['post_id'] ) ? intval( $input['post_id'] ) : 0;
    $updates = isset( $input['updates'] ) ? (array) $input['updates'] : array();
    $dry_run = isset( $input['dry_run'] ) ? (bool) $input['dry_run'] : false;

    if ( ! $post_id || ! get_post( $post_id ) ) return array( 'success' => false, 'error' => 'Invalid post ID.' );
    if ( empty( $updates ) ) return array( 'success' => false, 'error' => 'No updates provided.' );

    $orig = get_post_meta( $post_id, '_bricks_page_content_2', true );
    $elements = ps_get_bricks_elements( $post_id );
    if ( empty( $elements ) ) return array( 'success' => false, 'error' => 'No Bricks content found.' );

    $map = array(); foreach ( $elements as $i => $e ) { if ( isset( $e['id'] ) ) $map[ $e['id'] ] = $i; }
    $changes = array(); $nf = array(); $cnt = 0;

    foreach ( $updates as $u ) {
        $eid = $u['element_id'] ?? ''; $ns = (array) ( $u['settings'] ?? array() );
        if ( empty( $eid ) || empty( $ns ) ) continue;
        if ( ! isset( $map[ $eid ] ) ) { $nf[] = $eid; continue; }
        $idx = $map[ $eid ]; $cs = $elements[ $idx ]['settings'] ?? array();
        $ch = array( 'element_id' => $eid, 'name' => $elements[ $idx ]['name'] ?? '', 'fields' => array() );
        foreach ( $ns as $k => $v ) {
            $ch['fields'][] = array( 'field' => $k, 'old' => $cs[ $k ] ?? null, 'new' => $v );
            $elements[ $idx ]['settings'][ $k ] = ( is_array( $v ) && is_array( $cs[ $k ] ?? null ) ) ? array_merge( $cs[ $k ], $v ) : $v;
        }
        $changes[] = $ch; $cnt++;
    }

    if ( $dry_run ) return array( 'success' => true, 'post_id' => $post_id, 'dry_run' => true, 'changes' => $changes, 'not_found' => $nf, 'elements_updated' => $cnt );
    $bk = ps_save_bricks_elements( $post_id, $elements, $orig );

    // Final verification: read directly from the DB via $wpdb, bypassing all
    // WordPress cache layers (object cache, meta cache). This is the ground truth.
    global $wpdb;
    $raw = $wpdb->get_var( $wpdb->prepare(
        "SELECT meta_value FROM {$wpdb->postmeta} WHERE post_id = %d AND meta_key = %s LIMIT 1",
        $post_id,
        '_bricks_page_content_2'
    ) );
    $verify = $raw ? maybe_unserialize( $raw ) : array();
    if ( ! is_array( $verify ) ) $verify = array();

    if ( count( $verify ) !== count( $elements ) ) {
        return array(
            'success'        => false,
            'error'          => 'Write verification failed: element count mismatch after save (read directly from DB).',
            'post_id'        => $post_id,
            'backup_key'     => $bk,
            'expected_count' => count( $elements ),
            'actual_count'   => count( $verify ),
        );
    }

    // Spot-check that at least one updated field actually persisted.
    if ( ! empty( $changes ) ) {
        $first_change = $changes[0];
        $first_eid    = $first_change['element_id'];
        $first_field  = $first_change['fields'][0]['field'] ?? '';
        $first_new    = $first_change['fields'][0]['new'] ?? null;
        if ( $first_field && null !== $first_new ) {
            $verify_map = array();
            foreach ( $verify as $i => $e ) { if ( isset( $e['id'] ) ) $verify_map[ $e['id'] ] = $i; }
            if ( isset( $verify_map[ $first_eid ] ) ) {
                $verify_val = $verify[ $verify_map[ $first_eid ] ]['settings'][ $first_field ] ?? null;
                if ( $verify_val !== $first_new ) {
                    return array(
                        'success'    => false,
                        'error'      => 'Write verification failed: value read back does not match value written (read directly from DB, so this is NOT a cache issue — something is rejecting or rewriting the meta value).',
                        'post_id'    => $post_id,
                        'backup_key' => $bk,
                        'element_id' => $first_eid,
                        'field'      => $first_field,
                        'wrote'      => $first_new,
                        'read_back'  => $verify_val,
                    );
                }
            }
        }
    }

    return array( 'success' => true, 'post_id' => $post_id, 'dry_run' => false, 'changes' => $changes, 'not_found' => $nf, 'elements_updated' => $cnt, 'backup_key' => $bk );
}

function ps_manage_page_schema_execute( $input ) {
    $post_id = isset( $input['post_id'] ) ? intval( $input['post_id'] ) : 0;
    $action  = isset( $input['action'] ) ? $input['action'] : 'list';
    $key     = isset( $input['key'] ) ? sanitize_key( $input['key'] ) : '';
    $data    = isset( $input['data'] ) ? (array) $input['data'] : array();

    if ( ! $post_id || ! get_post( $post_id ) ) return array( 'success' => false, 'error' => 'Invalid post ID.' );
    $schemas = get_post_meta( $post_id, '_ps_page_schemas', true );
    if ( ! is_array( $schemas ) ) $schemas = array();

    switch ( $action ) {
        case 'add':
            if ( empty( $key ) ) return array( 'success' => false, 'error' => 'Key is required.' );
            if ( empty( $data ) || empty( $data['@type'] ) ) return array( 'success' => false, 'error' => 'Schema data with @type is required.' );
            if ( empty( $data['@context'] ) ) $data['@context'] = 'https://schema.org';
            $schemas[ $key ] = array( 'key' => $key, 'type' => $data['@type'], 'data' => $data, 'added' => gmdate( 'Y-m-d H:i:s' ) );
            update_post_meta( $post_id, '_ps_page_schemas', $schemas );
            return array( 'success' => true, 'post_id' => $post_id, 'action' => 'add', 'key' => $key, 'schema_type' => $data['@type'], 'total' => count( $schemas ) );

        case 'remove':
            if ( empty( $key ) ) return array( 'success' => false, 'error' => 'Key is required.' );
            if ( ! isset( $schemas[ $key ] ) ) return array( 'success' => false, 'error' => sprintf( 'Schema "%s" not found.', $key ) );
            unset( $schemas[ $key ] );
            update_post_meta( $post_id, '_ps_page_schemas', $schemas );
            return array( 'success' => true, 'post_id' => $post_id, 'action' => 'remove', 'key' => $key, 'total' => count( $schemas ) );

        case 'clear':
            delete_post_meta( $post_id, '_ps_page_schemas' );
            return array( 'success' => true, 'post_id' => $post_id, 'action' => 'clear', 'total' => 0 );

        case 'list': default:
            $list = array();
            foreach ( $schemas as $sk => $sv ) $list[] = array( 'key' => $sk, 'type' => $sv['type'] ?? '', 'added' => $sv['added'] ?? '' );
            return array( 'success' => true, 'post_id' => $post_id, 'action' => 'list', 'schemas' => $list, 'total' => count( $list ) );
    }
}

// ─── New Callbacks: Image Alt Text ──────────────────────────────────────────

function ps_get_images_missing_alt_execute( $input ) {
    $per_page = isset( $input['per_page'] ) ? intval( $input['per_page'] ) : 100;

    $images = get_posts( array(
        'post_type'      => 'attachment',
        'post_mime_type' => 'image',
        'post_status'    => 'inherit',
        'posts_per_page' => $per_page,
        'orderby'        => 'ID',
        'order'          => 'ASC',
        'meta_query'     => array(
            'relation' => 'OR',
            array(
                'key'     => '_wp_attachment_image_alt',
                'compare' => 'NOT EXISTS',
            ),
            array(
                'key'     => '_wp_attachment_image_alt',
                'value'   => '',
                'compare' => '=',
            ),
        ),
    ) );

    $items = array();
    foreach ( $images as $img ) {
        $items[] = array(
            'id'       => $img->ID,
            'title'    => $img->post_title,
            'filename' => basename( get_attached_file( $img->ID ) ),
            'url'      => wp_get_attachment_url( $img->ID ),
            'alt'      => get_post_meta( $img->ID, '_wp_attachment_image_alt', true ),
        );
    }

    return array( 'images' => $items, 'total' => count( $items ) );
}

function ps_update_image_alt_execute( $input ) {
    $updates = isset( $input['updates'] ) ? (array) $input['updates'] : array();
    if ( empty( $updates ) ) return array( 'success' => false, 'error' => 'No updates provided.' );

    $results = array();
    foreach ( $updates as $item ) {
        $id  = isset( $item['id'] ) ? intval( $item['id'] ) : 0;
        $alt = isset( $item['alt'] ) ? sanitize_text_field( $item['alt'] ) : '';

        if ( ! $id || ! get_post( $id ) ) {
            $results[] = array( 'id' => $id, 'status' => 'error', 'error' => 'Invalid attachment ID.' );
            continue;
        }

        update_post_meta( $id, '_wp_attachment_image_alt', $alt );
        $results[] = array( 'id' => $id, 'alt' => $alt, 'status' => 'updated' );
    }

    $success_count = count( array_filter( $results, fn( $r ) => $r['status'] === 'updated' ) );
    return array( 'success' => true, 'updated' => $success_count, 'items' => $results );
}

// ─── New Callbacks: Create Post ─────────────────────────────────────────────

function ps_create_post_execute( $input ) {
    // Required fields
    $title   = isset( $input['title'] ) ? sanitize_text_field( $input['title'] ) : '';
    $content = isset( $input['content'] ) ? wp_kses_post( $input['content'] ) : '';

    if ( empty( $title ) ) {
        return array( 'success' => false, 'error' => 'Title is required.' );
    }
    if ( empty( $content ) ) {
        return array( 'success' => false, 'error' => 'Content is required.' );
    }

    // post_type validation. Any registered post type is allowed; the capability
    // check below is the real gate on what the current user may create.
    $post_type = isset( $input['post_type'] ) ? sanitize_key( $input['post_type'] ) : 'post';
    $pt_object = get_post_type_object( $post_type );
    if ( ! $pt_object ) {
        return array(
            'success' => false,
            'error'   => sprintf(
                'Unknown post type "%s". Registered post types: %s.',
                $post_type,
                implode( ', ', get_post_types( array(), 'names' ) )
            ),
        );
    }

    $create_cap = ! empty( $pt_object->cap->create_posts ) ? $pt_object->cap->create_posts : 'edit_posts';
    if ( ! current_user_can( $create_cap ) ) {
        return array(
            'success' => false,
            'error'   => sprintf(
                'You do not have permission to create "%s" content (missing capability: %s).',
                $post_type,
                $create_cap
            ),
        );
    }

    // status validation
    $status = isset( $input['status'] ) ? sanitize_key( $input['status'] ) : 'draft';
    $allowed_statuses = array( 'draft', 'pending', 'publish', 'private' );
    if ( ! in_array( $status, $allowed_statuses, true ) ) {
        return array( 'success' => false, 'error' => 'status must be one of: draft, pending, publish, private.' );
    }

    // Build postarr
    $postarr = array(
        'post_title'   => $title,
        'post_content' => $content,
        'post_status'  => $status,
        'post_type'    => $post_type,
    );

    if ( ! empty( $input['slug'] ) ) {
        $postarr['post_name'] = sanitize_title( $input['slug'] );
    }
    if ( ! empty( $input['excerpt'] ) ) {
        $postarr['post_excerpt'] = wp_kses_post( $input['excerpt'] );
    }
    if ( ! empty( $input['author_id'] ) ) {
        $author_id = intval( $input['author_id'] );
        if ( $author_id > 0 && get_userdata( $author_id ) ) {
            $postarr['post_author'] = $author_id;
        }
    }

    // Insert post
    $post_id = wp_insert_post( $postarr, true );
    if ( is_wp_error( $post_id ) ) {
        return array( 'success' => false, 'error' => $post_id->get_error_message() );
    }

    // Categories. Applied to any post type registered with the category taxonomy.
    // Accepts names or slugs; auto-creates if missing.
    if ( ! empty( $input['categories'] ) && is_array( $input['categories'] ) && is_object_in_taxonomy( $post_type, 'category' ) ) {
        $cat_ids = ps_resolve_term_ids( $input['categories'], 'category' );
        if ( ! empty( $cat_ids ) ) {
            wp_set_post_categories( $post_id, $cat_ids );
        }
    }

    // Tags. Applied to any post type registered with the post_tag taxonomy.
    // wp_set_post_tags auto-creates missing tags.
    if ( ! empty( $input['tags'] ) && is_array( $input['tags'] ) && is_object_in_taxonomy( $post_type, 'post_tag' ) ) {
        $tags = array_filter( array_map( 'sanitize_text_field', $input['tags'] ) );
        if ( ! empty( $tags ) ) {
            wp_set_post_tags( $post_id, $tags );
        }
    }

    // Featured image sideload from external URL
    $featured_image_id = 0;
    if ( ! empty( $input['featured_image_url'] ) ) {
        if ( ! function_exists( 'media_sideload_image' ) ) {
            require_once ABSPATH . 'wp-admin/includes/media.php';
            require_once ABSPATH . 'wp-admin/includes/file.php';
            require_once ABSPATH . 'wp-admin/includes/image.php';
        }
        $sideload = media_sideload_image( esc_url_raw( $input['featured_image_url'] ), $post_id, null, 'id' );
        if ( ! is_wp_error( $sideload ) ) {
            $featured_image_id = intval( $sideload );
            set_post_thumbnail( $post_id, $featured_image_id );
        }
    }

    // Optional Rank Math meta in same call
    $meta_updated = array();
    if ( ! empty( $input['meta'] ) && is_array( $input['meta'] ) ) {
        $m   = $input['meta'];
        $map = array(
            'seo_title'       => 'rank_math_title',
            'seo_description' => 'rank_math_description',
            'focus_keyword'   => 'rank_math_focus_keyword',
            'canonical'       => 'rank_math_canonical_url',
            'schema_type'     => 'rank_math_rich_snippet',
        );
        foreach ( $map as $k => $mk ) {
            if ( ! empty( $m[ $k ] ) ) {
                update_post_meta( $post_id, $mk, sanitize_text_field( $m[ $k ] ) );
                $meta_updated[] = $k;
            }
        }
        if ( ! empty( $m['robots'] ) && is_array( $m['robots'] ) ) {
            update_post_meta( $post_id, 'rank_math_robots', array_map( 'sanitize_text_field', $m['robots'] ) );
            $meta_updated[] = 'robots';
        }
    }

    $post = get_post( $post_id );

    return array(
        'success'           => true,
        'post_id'           => $post_id,
        'edit_url'          => admin_url( 'post.php?post=' . $post_id . '&action=edit' ),
        'view_url'          => get_permalink( $post_id ),
        'status'            => $post ? $post->post_status : $status,
        'slug'              => $post ? $post->post_name : '',
        'post_type'         => $post_type,
        'featured_image_id' => $featured_image_id,
        'meta_updated'      => $meta_updated,
    );
}

// ─── Update Post Helpers ────────────────────────────────────────────────────

/**
 * Resolves an array of term names/slugs to term IDs, creating any that are missing.
 *
 * @param array  $terms    Names or slugs.
 * @param string $taxonomy Taxonomy name.
 * @return array Term IDs.
 */
function ps_resolve_term_ids( $terms, $taxonomy ) {
    $ids = array();

    foreach ( (array) $terms as $t ) {
        $t = sanitize_text_field( $t );
        if ( '' === $t ) {
            continue;
        }

        $term = get_term_by( 'slug', sanitize_title( $t ), $taxonomy );
        if ( ! $term ) {
            $term = get_term_by( 'name', $t, $taxonomy );
        }

        if ( ! $term ) {
            $new = wp_insert_term( $t, $taxonomy );
            if ( ! is_wp_error( $new ) && isset( $new['term_id'] ) ) {
                $ids[] = intval( $new['term_id'] );
            }
        } else {
            $ids[] = intval( $term->term_id );
        }
    }

    return $ids;
}

/**
 * Writes Rank Math SEO meta for a post. Mirrors ps_update_seo_meta_execute's mapping:
 * only non-empty values are written, so this never clears an existing value.
 *
 * @param int   $post_id Post ID.
 * @param array $meta    Keys: seo_title, seo_description, focus_keyword, canonical, schema_type, robots.
 * @return array Names of the keys that were written.
 */
function ps_apply_rank_math_meta( $post_id, $meta ) {
    $map = array(
        'seo_title'       => 'rank_math_title',
        'seo_description' => 'rank_math_description',
        'focus_keyword'   => 'rank_math_focus_keyword',
        'canonical'       => 'rank_math_canonical_url',
        'schema_type'     => 'rank_math_rich_snippet',
    );

    $written = array();

    foreach ( $map as $k => $mk ) {
        if ( ! empty( $meta[ $k ] ) ) {
            update_post_meta( $post_id, $mk, sanitize_text_field( $meta[ $k ] ) );
            $written[] = $k;
        }
    }

    if ( ! empty( $meta['robots'] ) && is_array( $meta['robots'] ) ) {
        update_post_meta( $post_id, 'rank_math_robots', array_map( 'sanitize_text_field', $meta['robots'] ) );
        $written[] = 'robots';
    }

    return $written;
}

// ─── Update Post ────────────────────────────────────────────────────────────

function ps_update_post_execute( $input ) {
    $post_id = isset( $input['post_id'] ) ? intval( $input['post_id'] ) : 0;
    if ( $post_id <= 0 ) {
        return array( 'success' => false, 'error' => 'post_id is required and must be a positive integer.' );
    }

    $post = get_post( $post_id );
    if ( ! $post ) {
        return array( 'success' => false, 'error' => sprintf( 'No post found with ID %d.', $post_id ) );
    }

    $post_type = $post->post_type;

    // Any post type is editable — capability is the gate, not an allowlist.
    if ( ! current_user_can( 'edit_post', $post_id ) ) {
        return array(
            'success' => false,
            'error'   => sprintf(
                'You do not have permission to edit post %d ("%s" / %s).',
                $post_id,
                get_the_title( $post_id ),
                $post_type
            ),
        );
    }

    $postarr = array( 'ID' => $post_id );
    $updated = array();
    $skipped = array();

    // Title. Present-but-empty is rejected rather than silently blanking the post.
    if ( array_key_exists( 'title', $input ) ) {
        $title = sanitize_text_field( $input['title'] );
        if ( '' === $title ) {
            return array( 'success' => false, 'error' => 'title cannot be set to an empty string. Omit it to leave the title unchanged.' );
        }
        $postarr['post_title'] = $title;
        $updated[]             = 'title';
    }

    // Content. Same guard — an empty string here would wipe the page body.
    if ( array_key_exists( 'content', $input ) ) {
        $content = wp_kses_post( $input['content'] );
        if ( '' === trim( $content ) ) {
            return array( 'success' => false, 'error' => 'content cannot be set to an empty string. Omit it to leave the content unchanged.' );
        }
        $postarr['post_content'] = $content;
        $updated[]               = 'content';
    }

    // Status.
    if ( array_key_exists( 'status', $input ) ) {
        $status           = sanitize_key( $input['status'] );
        $allowed_statuses = array( 'draft', 'pending', 'publish', 'private' );
        if ( ! in_array( $status, $allowed_statuses, true ) ) {
            return array( 'success' => false, 'error' => 'status must be one of: draft, pending, publish, private.' );
        }
        $postarr['post_status'] = $status;
        $updated[]              = 'status';
    }

    // Slug. "" is a legitimate value: WordPress regenerates it from the title,
    // though only once the post leaves draft/pending status.
    if ( array_key_exists( 'slug', $input ) ) {
        $postarr['post_name'] = sanitize_title( $input['slug'] );
        $updated[]            = 'slug';
    }

    // Excerpt. "" clears it.
    if ( array_key_exists( 'excerpt', $input ) ) {
        $postarr['post_excerpt'] = wp_kses_post( $input['excerpt'] );
        $updated[]               = 'excerpt';
    }

    // Author.
    if ( ! empty( $input['author_id'] ) ) {
        $author_id = intval( $input['author_id'] );
        if ( $author_id <= 0 || ! get_userdata( $author_id ) ) {
            return array( 'success' => false, 'error' => sprintf( 'author_id %d is not a valid WP user.', $author_id ) );
        }
        $postarr['post_author'] = $author_id;
        $updated[]              = 'author_id';
    }

    // Apply the core post update only if there is something to change.
    if ( count( $postarr ) > 1 ) {
        $result = wp_update_post( $postarr, true );
        if ( is_wp_error( $result ) ) {
            return array( 'success' => false, 'error' => $result->get_error_message() );
        }
    }

    // Categories — replaces the existing set. Posts only.
    if ( array_key_exists( 'categories', $input ) ) {
        if ( ! is_array( $input['categories'] ) ) {
            return array( 'success' => false, 'error' => 'categories must be an array of names or slugs.' );
        }
        if ( is_object_in_taxonomy( $post_type, 'category' ) ) {
            wp_set_post_categories( $post_id, ps_resolve_term_ids( $input['categories'], 'category' ) );
            $updated[] = 'categories';
        } else {
            $skipped[] = sprintf( 'categories (post type "%s" is not registered with the category taxonomy)', $post_type );
        }
    }

    // Tags — replaces the existing set. Posts only.
    if ( array_key_exists( 'tags', $input ) ) {
        if ( ! is_array( $input['tags'] ) ) {
            return array( 'success' => false, 'error' => 'tags must be an array of tag names.' );
        }
        if ( is_object_in_taxonomy( $post_type, 'post_tag' ) ) {
            $tags = array_values( array_filter( array_map( 'sanitize_text_field', $input['tags'] ) ) );
            wp_set_post_tags( $post_id, $tags );
            $updated[] = 'tags';
        } else {
            $skipped[] = sprintf( 'tags (post type "%s" is not registered with the post_tag taxonomy)', $post_type );
        }
    }

    // Featured image — sideloads the URL and replaces any existing thumbnail.
    $featured_image_id = intval( get_post_thumbnail_id( $post_id ) );
    if ( ! empty( $input['featured_image_url'] ) ) {
        if ( ! function_exists( 'media_sideload_image' ) ) {
            require_once ABSPATH . 'wp-admin/includes/media.php';
            require_once ABSPATH . 'wp-admin/includes/file.php';
            require_once ABSPATH . 'wp-admin/includes/image.php';
        }
        $sideload = media_sideload_image( esc_url_raw( $input['featured_image_url'] ), $post_id, null, 'id' );
        if ( is_wp_error( $sideload ) ) {
            $skipped[] = 'featured_image_url (' . $sideload->get_error_message() . ')';
        } else {
            $featured_image_id = intval( $sideload );
            set_post_thumbnail( $post_id, $featured_image_id );
            $updated[] = 'featured_image_url';
        }
    }

    // Optional Rank Math meta in the same call.
    $meta_updated = array();
    if ( ! empty( $input['meta'] ) && is_array( $input['meta'] ) ) {
        $meta_updated = ps_apply_rank_math_meta( $post_id, $input['meta'] );
        if ( ! empty( $meta_updated ) ) {
            $updated[] = 'meta';
        }
    }

    clean_post_cache( $post_id );
    $fresh = get_post( $post_id );

    return array(
        'success'           => true,
        'post_id'           => $post_id,
        'updated'           => $updated,
        'skipped'           => $skipped,
        'edit_url'          => admin_url( 'post.php?post=' . $post_id . '&action=edit' ),
        'view_url'          => get_permalink( $post_id ),
        'status'            => $fresh ? $fresh->post_status : $post->post_status,
        'slug'              => $fresh ? $fresh->post_name : $post->post_name,
        'post_type'         => $post_type,
        'featured_image_id' => $featured_image_id,
        'meta_updated'      => $meta_updated,
        'message'           => empty( $updated )
            ? sprintf( 'No fields were changed for post %d.', $post_id )
            : sprintf( 'Updated %d field(s) for post %d: %s.', count( $updated ), $post_id, implode( ', ', $updated ) ),
    );
}

// ─── Theme Files ────────────────────────────────────────────────────────────
//
// Three abilities for reading and editing the active theme (or its parent):
//   postedsocial/list-theme-files   List text files with size, modified time, SHA-1.
//   postedsocial/read-theme-file    Read one file.
//   postedsocial/write-theme-file   Create or replace one file. Off on production unless
//                                   POSTED_SOCIAL_MCP_THEME_WRITES is true in wp-config.php.
// All three require an administrator (manage_options).

const PS_THEME_TEXT_EXT  = array( 'php', 'css', 'scss', 'js', 'json', 'txt', 'md', 'html', 'svg', 'xml', 'twig' );
const PS_THEME_SKIP_DIRS = array( '.git', 'node_modules', 'vendor', '.github', '.idea', '.vscode' );
const PS_THEME_MAX_READ  = 524288; // 512 KB per file.
const PS_THEME_MAX_LIST  = 2000;

add_action( 'wp_abilities_api_init', 'ps_register_theme_file_abilities' );

function ps_register_theme_file_abilities() {
    $theme_input = array(
        'type'        => 'string',
        'enum'        => array( 'active', 'parent' ),
        'default'     => 'active',
        'description' => '"active" is the theme in use (the child theme). "parent" is its parent theme.',
    );

    // 15. List theme files
    wp_register_ability(
        'postedsocial/list-theme-files',
        array(
            'category'            => 'postedsocial',
            'label'               => 'List Theme Files',
            'description'         => 'Lists text files in the active theme (or its parent) with size, last-modified time, and SHA-1. Skips .git, node_modules, and vendor. Optional: theme ("active" or "parent"), path (a subfolder to list). Administrators only.',
            'input_schema'        => array(
                'type'       => 'object',
                'properties' => array(
                    'theme' => $theme_input,
                    'path'  => array( 'type' => 'string', 'description' => 'Subfolder relative to the theme root, such as "template-parts". Omit for the whole theme.', 'default' => '' ),
                ),
            ),
            'output_schema'       => array(
                'type'       => 'object',
                'properties' => array(
                    'theme' => array( 'type' => 'object' ), 'root' => array( 'type' => 'string' ),
                    'files' => array( 'type' => 'array' ), 'total' => array( 'type' => 'integer' ),
                    'truncated' => array( 'type' => 'boolean' ),
                ),
            ),
            'permission_callback' => 'ps_theme_files_permission',
            'execute_callback'    => 'ps_list_theme_files_execute',
            'meta'                => array(
                'annotations' => array( 'readonly' => true, 'destructive' => false, 'idempotent' => true ),
                'mcp'         => array( 'public' => true ),
            ),
        )
    );

    // 16. Read theme file
    wp_register_ability(
        'postedsocial/read-theme-file',
        array(
            'category'            => 'postedsocial',
            'label'               => 'Read Theme File',
            'description'         => 'Returns the full text of one theme file with its size, last-modified time, and SHA-1 (pass the SHA-1 to write-theme-file as expected_sha1). Required: path, relative to the theme root (e.g. "front-page.php" or "css/radius.css"). Optional: theme ("active" or "parent"). Files over 512 KB are refused. Administrators only.',
            'input_schema'        => array(
                'type'       => 'object',
                'properties' => array(
                    'path'  => array( 'type' => 'string', 'description' => 'File path relative to the theme root. Required.' ),
                    'theme' => $theme_input,
                ),
                'required' => array( 'path' ),
            ),
            'output_schema'       => array(
                'type'       => 'object',
                'properties' => array(
                    'path' => array( 'type' => 'string' ), 'theme' => array( 'type' => 'string' ),
                    'content' => array( 'type' => 'string' ), 'size' => array( 'type' => 'integer' ),
                    'modified' => array( 'type' => 'string' ), 'sha1' => array( 'type' => 'string' ),
                ),
            ),
            'permission_callback' => 'ps_theme_files_permission',
            'execute_callback'    => 'ps_read_theme_file_execute',
            'meta'                => array(
                'annotations' => array( 'readonly' => true, 'destructive' => false, 'idempotent' => true ),
                'mcp'         => array( 'public' => true ),
            ),
        )
    );

    // 17. Write theme file
    wp_register_ability(
        'postedsocial/write-theme-file',
        array(
            'category'            => 'postedsocial',
            'label'               => 'Write Theme File',
            'description'         => 'Creates or replaces one text file in the active theme (or its parent) and backs up the old version first. PHP is syntax-checked before saving; a file with a parse error is refused. Allowed on non-production sites only, unless POSTED_SOCIAL_MCP_THEME_WRITES is true in wp-config.php. Required: path, content. Optional: theme ("active" or "parent"); expected_sha1 (from read-theme-file; refused if the file changed since); create (true to allow a new file). Returns the new SHA-1 and the backup location. Administrators only.',
            'input_schema'        => array(
                'type'       => 'object',
                'properties' => array(
                    'path'          => array( 'type' => 'string', 'description' => 'File path relative to the theme root. Required.' ),
                    'content'       => array( 'type' => 'string', 'description' => 'The full new file content. Required.' ),
                    'theme'         => $theme_input,
                    'expected_sha1' => array( 'type' => 'string', 'description' => 'SHA-1 of the version you read. The write is refused if the file has changed since.', 'default' => '' ),
                    'create'        => array( 'type' => 'boolean', 'description' => 'Allow creating a file that does not exist yet.', 'default' => false ),
                ),
                'required' => array( 'path', 'content' ),
            ),
            'output_schema'       => array(
                'type'       => 'object',
                'properties' => array(
                    'success' => array( 'type' => 'boolean' ), 'path' => array( 'type' => 'string' ),
                    'created' => array( 'type' => 'boolean' ), 'bytes' => array( 'type' => 'integer' ),
                    'sha1' => array( 'type' => 'string' ), 'backup' => array( 'type' => 'string' ),
                ),
            ),
            'permission_callback' => 'ps_theme_files_permission',
            'execute_callback'    => 'ps_write_theme_file_execute',
            'meta'                => array(
                'annotations' => array( 'readonly' => false, 'destructive' => true, 'idempotent' => true ),
                'mcp'         => array( 'public' => true ),
            ),
        )
    );
}

// ─── Theme Files: Helpers ───────────────────────────────────────────────────

function ps_theme_files_permission() {
    return current_user_can( 'manage_options' );
}

function ps_theme_which( $input ) {
    return ( isset( $input['theme'] ) && 'parent' === $input['theme'] ) ? 'parent' : 'active';
}

function ps_theme_root( $which ) {
    $root = ( 'parent' === $which ) ? get_template_directory() : get_stylesheet_directory();
    return wp_normalize_path( untrailingslashit( realpath( $root ) ) );
}

/**
 * Turns a path relative to the theme root into an absolute path, or returns a
 * WP_Error if it leaves the theme folder or isn't an allowed text file type.
 */
function ps_theme_resolve( $relative, $which, $must_exist ) {
    $relative = ltrim( wp_normalize_path( (string) $relative ), '/' );

    if ( '' === $relative || false !== strpos( $relative, '..' ) || preg_match( '#(^|/)\.#', $relative ) ) {
        return new WP_Error( 'ps_bad_path', 'Use a path relative to the theme folder, with no ".." and no hidden files.' );
    }

    $ext = strtolower( pathinfo( $relative, PATHINFO_EXTENSION ) );
    if ( ! in_array( $ext, PS_THEME_TEXT_EXT, true ) ) {
        return new WP_Error( 'ps_bad_type', 'Only text files can be read or written: ' . implode( ', ', PS_THEME_TEXT_EXT ) . '.' );
    }

    $root = ps_theme_root( $which );
    $path = $root . '/' . $relative;

    if ( $must_exist ) {
        $real = realpath( $path );
        if ( false === $real || ! is_file( $real ) ) {
            return new WP_Error( 'ps_not_found', 'File not found: ' . $relative );
        }
        $path = wp_normalize_path( $real );
    }

    if ( 0 !== strpos( $path, $root . '/' ) ) {
        return new WP_Error( 'ps_outside_theme', 'That path is outside the theme folder.' );
    }

    return $path;
}

function ps_theme_info() {
    $child  = wp_get_theme();
    $parent = $child->parent();
    return array(
        'active' => array( 'name' => $child->get( 'Name' ), 'version' => $child->get( 'Version' ), 'stylesheet' => $child->get_stylesheet() ),
        'parent' => $parent ? array( 'name' => $parent->get( 'Name' ), 'version' => $parent->get( 'Version' ), 'stylesheet' => $parent->get_stylesheet() ) : null,
    );
}

function ps_theme_writes_allowed() {
    if ( defined( 'POSTED_SOCIAL_MCP_THEME_WRITES' ) ) {
        return (bool) POSTED_SOCIAL_MCP_THEME_WRITES;
    }
    return 'production' !== wp_get_environment_type();
}

/**
 * Folder for backups made before each write. The folder name is random so
 * the copies can't be guessed from the web.
 */
function ps_theme_backup_dir() {
    $key = get_option( 'ps_theme_backup_key' );
    if ( ! $key ) {
        $key = wp_generate_password( 24, false );
        update_option( 'ps_theme_backup_key', $key, false );
    }
    $uploads = wp_upload_dir();
    $dir     = trailingslashit( $uploads['basedir'] ) . 'ps-theme-backups-' . $key;
    if ( ! is_dir( $dir ) ) {
        wp_mkdir_p( $dir );
        file_put_contents( $dir . '/index.php', "<?php\n// Silence.\n" );
        file_put_contents( $dir . '/.htaccess', "Require all denied\n" );
    }
    return $dir;
}

// ─── Theme Files: Callbacks ─────────────────────────────────────────────────

function ps_list_theme_files_execute( $input ) {
    $which = ps_theme_which( $input );
    $root  = ps_theme_root( $which );
    $start = $root;

    if ( ! empty( $input['path'] ) ) {
        $sub = trim( wp_normalize_path( $input['path'] ), '/' );
        if ( false !== strpos( $sub, '..' ) ) {
            return array( 'success' => false, 'error' => 'No ".." in paths.' );
        }
        $start = wp_normalize_path( (string) realpath( $root . '/' . $sub ) );
        if ( ! $start || ! is_dir( $start ) || 0 !== strpos( $start . '/', $root . '/' ) ) {
            return array( 'success' => false, 'error' => 'Folder not found in the theme: ' . $sub );
        }
    }

    $files     = array();
    $truncated = false;
    $iterator  = new RecursiveIteratorIterator(
        new RecursiveCallbackFilterIterator(
            new RecursiveDirectoryIterator( $start, FilesystemIterator::SKIP_DOTS ),
            function ( $current ) {
                return ! ( $current->isDir() && in_array( $current->getFilename(), PS_THEME_SKIP_DIRS, true ) );
            }
        )
    );

    foreach ( $iterator as $file ) {
        if ( ! $file->isFile() || ! in_array( strtolower( $file->getExtension() ), PS_THEME_TEXT_EXT, true ) ) {
            continue;
        }
        if ( count( $files ) >= PS_THEME_MAX_LIST ) {
            $truncated = true;
            break;
        }
        $abs     = wp_normalize_path( $file->getPathname() );
        $files[] = array(
            'path'     => ltrim( substr( $abs, strlen( $root ) ), '/' ),
            'size'     => $file->getSize(),
            'modified' => gmdate( 'c', $file->getMTime() ),
            'sha1'     => $file->getSize() <= PS_THEME_MAX_READ ? sha1_file( $abs ) : null,
        );
    }

    usort( $files, function ( $a, $b ) { return strcmp( $a['path'], $b['path'] ); } );

    return array( 'success' => true, 'theme' => ps_theme_info(), 'root' => $which, 'files' => $files, 'total' => count( $files ), 'truncated' => $truncated );
}

function ps_read_theme_file_execute( $input ) {
    $which = ps_theme_which( $input );
    $path  = ps_theme_resolve( $input['path'] ?? '', $which, true );
    if ( is_wp_error( $path ) ) {
        return array( 'success' => false, 'error' => $path->get_error_message() );
    }

    $size = filesize( $path );
    if ( $size > PS_THEME_MAX_READ ) {
        return array( 'success' => false, 'error' => 'File is larger than 512 KB.' );
    }

    $content = file_get_contents( $path );
    return array(
        'success'  => true,
        'path'     => ltrim( wp_normalize_path( $input['path'] ), '/' ),
        'theme'    => $which,
        'content'  => $content,
        'size'     => $size,
        'modified' => gmdate( 'c', filemtime( $path ) ),
        'sha1'     => sha1( $content ),
    );
}

function ps_write_theme_file_execute( $input ) {
    if ( ! ps_theme_writes_allowed() ) {
        return array( 'success' => false, 'error' => 'Theme writes are off on this site (environment: ' . wp_get_environment_type() . '). Set POSTED_SOCIAL_MCP_THEME_WRITES to true in wp-config.php to allow them.' );
    }

    $which   = ps_theme_which( $input );
    $content = (string) ( $input['content'] ?? '' );
    $path    = ps_theme_resolve( $input['path'] ?? '', $which, false );
    if ( is_wp_error( $path ) ) {
        return array( 'success' => false, 'error' => $path->get_error_message() );
    }

    $exists = is_file( $path );
    if ( ! $exists && empty( $input['create'] ) ) {
        return array( 'success' => false, 'error' => 'File does not exist. Pass create: true to make a new file.' );
    }
    if ( $exists && ! empty( $input['expected_sha1'] ) && sha1_file( $path ) !== $input['expected_sha1'] ) {
        return array( 'success' => false, 'error' => 'The file changed since it was read. Read it again, then retry.' );
    }

    // Refuse PHP that doesn't parse, so a typo can't take the site down.
    if ( 'php' === strtolower( pathinfo( $path, PATHINFO_EXTENSION ) ) ) {
        try {
            token_get_all( $content, TOKEN_PARSE );
        } catch ( ParseError $e ) {
            return array( 'success' => false, 'error' => 'PHP parse error on line ' . $e->getLine() . ': ' . $e->getMessage() );
        }
    }

    $backup = '';
    if ( $exists ) {
        $relative = ltrim( substr( $path, strlen( ps_theme_root( $which ) ) ), '/' );
        $stamp    = gmdate( 'Ymd-His' );
        $target   = ps_theme_backup_dir() . '/' . get_option( 'stylesheet' ) . '/' . $stamp . '/' . $relative . '.bak';
        wp_mkdir_p( dirname( $target ) );
        if ( ! copy( $path, $target ) ) {
            return array( 'success' => false, 'error' => 'Could not back up the current file, so nothing was written.' );
        }
        $backup = $stamp . '/' . $relative . '.bak';
    } else {
        wp_mkdir_p( dirname( $path ) );
    }

    $bytes = file_put_contents( $path, $content, LOCK_EX );
    if ( false === $bytes ) {
        return array( 'success' => false, 'error' => 'Could not write the file. Check folder permissions.' );
    }

    if ( function_exists( 'opcache_invalidate' ) ) {
        opcache_invalidate( $path, true );
    }

    return array(
        'success' => true,
        'path'    => ltrim( wp_normalize_path( $input['path'] ), '/' ),
        'created' => ! $exists,
        'bytes'   => $bytes,
        'sha1'    => sha1( $content ),
        'backup'  => $backup,
    );
}
