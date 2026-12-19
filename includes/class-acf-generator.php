<?php
/**
 * ACF PHP snippet generator and HTML-to-ACF mapper.
 *
 * @package ACF_CraftStudio
 */
if (!defined('ABSPATH')) { exit; }

class ACFCS_ACF_Generator {
    private $scaffolder;
    public function __construct($scaffolder = null) { $this->scaffolder = $scaffolder ?: new ACFCS_Scaffolder(); }

    public function acf_active() { return function_exists('acf_get_field_groups'); }

    public function field_groups() {
        // NOTE: ACF's acf_get_field_groups() must be called ONCE per request —
        // a second call returns only local-JSON duplicates (DB groups vanish).
        // Memoize the resolved list for the rest of the request.
        static $cached_groups = null;
        if (null !== $cached_groups) return $cached_groups;
        if (!$this->acf_active()) return array();
        // NOTE: no 'status' => 'publish' arg — ACF ignores/returns nothing for it;
        // the default query returns active (published) groups.
        $groups = acf_get_field_groups();
        // ACF can return the same group twice (DB post + local JSON, e.g. a
        // parent-theme acf-json file) and acf_get_fields($groupArray) is
        // cache/order-fragile across duplicates. Dedupe by key, preferring
        // the entry that actually carries fields, and trust $g['fields'] first.
        $by_key = array();
        foreach ((array)$groups as $g) {
            $fields = (!empty($g['fields']) && is_array($g['fields'])) ? $g['fields'] : acf_get_fields($g);
            if (is_array($fields) && !empty($fields)) { $g['fields']=$fields; }
            $k = $g['key'] ?? '';
            if ('' === $k) { $by_key[] = $g; continue; }
            if (!isset($by_key[$k]) || empty($by_key[$k]['fields'])) { $by_key[$k] = $g; }
        }
        $cached_groups = array_values($by_key);
        return $cached_groups;
    }

    public function find_group($key) {
        foreach ($this->field_groups() as $g) {
            if (($g['key']??'')===$key || (string)($g['ID']??'')===(string)$key) return $g;
        }
        return null;
    }

    private function esc($s){ return str_replace(array('\\',"'"), array('\\\\',"\\'"), (string)$s); }
    private function varname($name){
        $v = preg_replace('/[^a-z0-9_]/','_', strtolower((string)$name));
        if ($v===''||ctype_digit($v[0])) $v='field_'.$v;
        return $v;
    }

    /** Generate template PHP for a group (or single field). */
    public function generate_for_fields($fields, $context='page', $depth=0){
        $out="";
        foreach ((array)$fields as $f) $out .= $this->field_snippet($f,$depth,$context)."\n";
        return $out;
    }
    private $gen_opts=array();
    public function generate_for_group($group_key,$opts=array()){
        $g=$this->find_group($group_key);
        if(!$g) return new WP_Error('acfcs_no_group', __('Field group not found.','acf-craftstudio'));
        $opts=is_array($opts)?$opts:array();
        $img_ret = $opts['image_return'] ?? 'array';
        $strict  = in_array(($opts['strictness'] ?? 'standard'), array('strict','standard'), true) ? ($opts['strictness'] ?? 'standard') : 'standard';
        $loop_t  = $opts['loop_type'] ?? 'single';
        $this->gen_opts=array(
            'image_return'=>in_array($img_ret,array('array','url','id'),true)?$img_ret:'array',
            'partial_name'=>sanitize_text_field($opts['partial_name']??''),
            'strictness'=>$strict,
            'include_escaping'=>!isset($opts['include_escaping']) || (bool)$opts['include_escaping'],
            'include_empty'=>!isset($opts['include_empty']) || (bool)$opts['include_empty'],
            'include_reset'=>(bool)($opts['include_reset']??false),
            'loop_type'=>in_array($loop_t,array('single','repeater','flexible','wp_query'),true)?$loop_t:'single',
        );
        $body = $this->generate_for_fields( $g['fields'] ?? array() );
        $this->apply_body_options( $body );

        if('wp_query'===$this->gen_opts['loop_type']){
            $posts_per_page = isset($opts['posts_per_page']) ? min(100, max(1, absint($opts['posts_per_page']))) : 6;
            $post_type      = sanitize_key((string) ($opts['post_type'] ?? ''));
            $orderby        = sanitize_key((string) ($opts['orderby'] ?? 'date'));
            $orderby        = in_array($orderby, array('date','title','menu_order','modified','rand'), true) ? $orderby : 'date';
            $order          = 'ASC' === strtoupper((string) ($opts['order'] ?? 'DESC')) ? 'ASC' : 'DESC';
            $args = array( "'posts_per_page' => " . $posts_per_page );
            if('' !== $post_type) $args[] = "'post_type' => '" . $this->esc($post_type) . "'";
            $args[] = "'orderby' => '" . $orderby . "'";
            $args[] = "'order' => '" . $order . "'";
            $args[] = "'no_found_rows' => true";
            $body="<?php \$acfcs_query = new WP_Query( array( " . implode(', ', $args) . " ) ); ?>\n<?php if ( \$acfcs_query->have_posts() ) : while ( \$acfcs_query->have_posts() ) : \$acfcs_query->the_post(); ?>\n".$body."<?php endwhile; endif; ?>\n";
            $this->gen_opts['include_reset']=true;
        } elseif('repeater'===$this->gen_opts['loop_type'] || 'flexible'===$this->gen_opts['loop_type']){
            $want_type = ('repeater'===$this->gen_opts['loop_type']) ? 'repeater' : 'flexible_content';
            $loop_field = null;
            foreach(($g['fields']??array()) as $gf){ if(($gf['type']??'')===$want_type){ $loop_field=$gf; break; } }
            if(!$loop_field){
                $body="<!-- ACF CraftStudio: loop type '".$this->gen_opts['loop_type']."' selected, but this group has no ".($want_type==='repeater'?'Repeater':'Flexible Content')." field — outputs below are single-record fields. -->\n".$body;
            } else {
                // Real loop: the loop field is rendered inside have_rows()/the_row(),
                // all other group fields stay single-record above/below it.
                $loop_name = (string) ($loop_field['name'] ?? '');
                $rest      = array();
                foreach(($g['fields']??array()) as $gf){
                    if(($gf['name'] ?? '') === $loop_name){ continue; }
                    $rest[] = $gf;
                }
                $loop_body = '';
                if('repeater' === $want_type){
                    foreach(($loop_field['sub_fields'] ?? array()) as $sf){ $loop_body .= $this->field_snippet($sf, 2, 'repeater'); }
                    $loop_code = "<?php if ( have_rows('" . $this->esc($loop_name) . "') ) : ?>\n\t<?php while ( have_rows('" . $this->esc($loop_name) . "') ) : the_row(); ?>\n" . $loop_body . "\t<?php endwhile; ?>\n<?php endif; ?>\n";
                } else {
                    // Flexible: every layout gets its own branch (no first-layout-only shortcut).
                    $loop_code = "<?php if ( have_rows('" . $this->esc($loop_name) . "') ) : ?>\n";
                    foreach(($loop_field['layouts'] ?? array()) as $layout){
                        $lname = (string) ($layout['name'] ?? 'layout');
                        $loop_code .= "\t<?php while ( have_rows('" . $this->esc($loop_name) . "') ) : the_row(); ?>\n";
                        $loop_code .= "\t<?php if ('" . $this->esc($lname) . "' === get_row_layout()) : ?>\n";
                        $loop_code .= "\t\t<?php // Layout: " . $this->esc($layout['label'] ?? $lname) . " — template-part: template-parts/flexible/" . $this->esc($lname) . ".php ?>\n";
                        foreach(($layout['sub_fields'] ?? array()) as $sf){ $loop_code .= $this->field_snippet($sf, 3, 'flex-content'); }
                        $loop_code .= "\t<?php endif; ?>\n\t<?php endwhile; ?>\n";
                    }
                    $loop_code .= "<?php endif; ?>\n";
                }
                $body = $this->generate_for_fields($rest) . "\n" . $loop_code;
                $this->apply_body_options( $body );
            }
        }
        if($this->gen_opts['include_reset']) $body.="\n<?php wp_reset_postdata(); ?>\n";
        $title=$g['title']??$group_key;
        $extra='';
        if(''!==$this->gen_opts['partial_name']) $extra.=" * Partial: ".$this->gen_opts['partial_name']."\n";
        $extra.=" * Image return: ".$this->gen_opts['image_return']." | Escaping: ".$this->gen_opts['strictness']."\n";
        $extra.=" * Loop type: ".$this->gen_opts['loop_type']." | Empty checks: ".($this->gen_opts['include_empty']?'on':'off')." | wp_reset_postdata(): ".($this->gen_opts['include_reset']?'yes':'no')."\n";
        $out="<?php\n/**\n * ACF template: {$title}\n * Generated by ACF CraftStudio — escaped output, edit freely.\n * Field group: {$group_key}\n{$extra} */\ndefined('ABSPATH')||exit;\n?>\n".$body;

        $partial_note = '' !== $this->gen_opts['partial_name'] ? trim((string) $this->gen_opts['partial_name']) : '';
        $partial_slug = $partial_note !== '' ? strtolower( preg_replace( '/[^a-z0-9]+/i', '-', preg_replace( '/\.php$/i', '', $partial_note ) ) ) : '';

        if('' !== $partial_slug){
            $out .= "\n<?php\n/**\n * Partial: " . $partial_note . "\n"
                . " * Use from a template: get_template_part( '" . $partial_slug . "', null, array( 'post_id' => get_the_ID() ) );\n"
                . " * \$args: post_id (post to read fields from), sub (repeater/flexible sub-array).\n"
                . " *\n * @package " . get_stylesheet() . "\n */\n"
                . "defined( 'ABSPATH' ) || exit;\n\n"
                . "if ( ! function_exists( 'acfcs_partial_field' ) ) {\n"
                . "\t/**\n\t * Read a field for this partial (\$args-aware).\n\t *\n\t * @param array  \$args get_template_part() \$args.\n\t * @param string \$name Field name.\n\t * @return mixed\n\t */\n"
                . "\tfunction acfcs_partial_field( \$args, \$name ) {\n"
                . "\t\t\$args = is_array( \$args ) ? \$args : array();\n\n"
                . "\t\tif ( isset( \$args['sub'] ) && is_array( \$args['sub'] ) ) {\n"
                . "\t\t\treturn \$args['sub'][ \$name ] ?? null;\n"
                . "\t\t}\n\n"
                . "\t\t\$post_id = isset( \$args['post_id'] ) ? absint( \$args['post_id'] ) : 0;\n\n"
                . "\t\treturn \$post_id ? get_field( \$name, \$post_id ) : get_field( \$name );\n"
                . "\t}\n}\n";
        }
        $this->gen_opts=array();
        return $out;
    }

    /**
     * Apply Include-Escaping / Include-Empty-Checks / Strictness to a body.
     *
     * @param string $body Body (by reference via return).
     * @return void
     */
    private function apply_body_options( &$body ) {
        if ( ! $this->gen_opts['include_escaping'] ) {
            $body = preg_replace( '/\b(esc_html|esc_url|esc_attr|wp_kses_post)\(/', '(', $body );
            $body = str_replace( "'esc_html'", "'strval'", $body );
        }

        if ( 'strict' === $this->gen_opts['strictness'] ) {
            // Strict: every getter carries a `?? null` fallback so unknown keys
            // never reach esc_*() as arrays (PHP 8 warning + "Array" output).
            $body = $this->harden_field_guards( $body );
        }

        if ( ! $this->gen_opts['include_empty'] ) {
            $body = $this->strip_empty_guards( $body );
        }
    }

    /**
     * Harden generated field guards for the "Strict" escaping mode.
     *
     * @param string $body Generated PHP/HTML mix.
     * @return string
     */
    private function harden_field_guards( $body ) {
        return preg_replace_callback(
            "/get_(?:sub_)?field\(\s*'(?:[^'\\\\]|\\\\.)*'\s*\)(\s*\?\?\s*null)?/",
            function ( $m ) {
                return $m[0] . ( isset( $m[1] ) && '' !== trim( (string) $m[1] ) ? '' : ' ?? null' );
            },
            $body
        );
    }

    /**
     * Remove per-field empty guards (keeping loop guards) from generated code.
     * Field guards look like: $x = get_field('y'); if ($x ...) :  or
     * if (get_field('y')) :  (true_false). Their matching endif lines are
     * dropped via a stack so repeater/flexible endifs survive.
     */
    private function strip_empty_guards($body){
        $lines=explode("\n",$body); $out=array(); $stack=array();
        foreach($lines as $line){
            $is_field_guard=false; $is_loop_guard=false;
            if(preg_match('/^\s*<\?php\s+\$[a-zA-Z_][a-zA-Z0-9_]*\s*=\s*(?:get_field|get_sub_field)\b.*?;\s*if\s*\(.*\)\s*:\s*\?>/', $line)){
                $is_field_guard=true;
                $line=preg_replace('/;\s*if\s*\(.*\)\s*:\s*\?>/', '; ?>', $line);
            } elseif(preg_match('/^\s*<\?php\s+if\s*\(\s*(?:get_field|get_sub_field)\b.*\)\s*:\s*\?>/', $line)){
                $is_field_guard=true;
                $line='';
            } elseif(preg_match('/<\?php\s+(if|while)\s*\(.*(have_rows|the_row|get_row_layout)/', $line)){
                $is_loop_guard=true;
            }
            if($is_loop_guard) $stack[]='loop';
            if($is_field_guard) $stack[]='field';
            if(preg_match('/^\s*<\?php\s+endif;\s*\?>/', $line)){
                $top=array_pop($stack);
                if('field'===$top) continue; // drop this endif
            }
            if($is_field_guard && ''===$line) continue;
            $out[]=$line;
        }
        return implode("\n",$out);
    }

    private function field_snippet($f,$depth=0,$ctx='page',$getter_override=null){
        $indent=str_repeat("\t",$depth);
        $name=$f['name']??''; $type=$f['type']??'text'; $label=$f['label']??$name;
        if($name==='') return $indent."<!-- ACF field without name: ".esc_html($label)." -->\n";
        $v=$this->varname($name); $n=$this->esc($name);
        $sub = ($depth>0);
        $getter = null !== $getter_override ? $getter_override : ($sub ? "get_sub_field('{$n}')" : "get_field('{$n}')");

        switch($type){
            case 'repeater':
                $s=$indent."<?php if (have_rows('{$n}')) : ?>\n".$indent."\t<div class=\"acf-repeater--".esc_attr($name)."\">\n".$indent."\t\t<?php while (have_rows('{$n}')) : the_row(); ?>\n";
                foreach(($f['sub_fields']??array()) as $sf){ $s.=$this->field_snippet($sf,$depth+3,$ctx); }
                $s.=$indent."\t\t<?php endwhile; ?>\n".$indent."\t</div>\n".$indent."<?php endif; ?>\n"; return $s;
            case 'flexible_content':
                $s=$indent."<?php if (have_rows('{$n}')) : ?>\n";
                foreach(($f['layouts']??array()) as $layout){
                    $lname=$layout['name']??'layout';
                    $s.=$indent."\t<?php while (have_rows('{$n}')) : the_row(); ?>\n";
                    $s.=$indent."\t<?php if ('". $this->esc($lname) ."' === get_row_layout()) : ?>\n";
                    $s.=$indent."\t\t<?php // Layout: ".esc_html($layout['label']??$lname)." — template-part: template-parts/flexible/".esc_attr($lname).".php ?>\n";
                    foreach(($layout['sub_fields']??array()) as $sf){ $s.=$this->field_snippet($sf,$depth+3,$ctx); }
                    $s.=$indent."\t<?php endif; ?>\n".$indent."\t<?php endwhile; ?>\n";
                }
                $s.=$indent."<?php endif; ?>\n"; return $s;
            case 'group':
                $s=$indent."<?php \${$v} = {$getter}; if (is_array(\${$v})) : ?>\n".$indent."\t<div class=\"acf-group--".esc_attr($name)."\">\n";
                foreach(($f['sub_fields']??array()) as $sf){
                    $sn=$sf['name']??'';
                    if(''===$sn) continue;
                    $s.=$this->field_snippet($sf,$depth+2,$ctx,"\${$v}['".$this->esc($sn)."'] ?? null");
                }
                $s.=$indent."\t</div>\n".$indent."<?php endif; ?>\n"; return $s;
            case 'image':
                $img_mode=$this->gen_opts['image_return']??'array';
                if('url'===$img_mode){
                    return $indent."<?php \${$v} = {$getter}; if (\${$v}) : ?>\n".$indent."\t<figure class=\"acf-".esc_attr($name)."\">\n".$indent."\t\t<img src=\"<?php echo esc_url(is_array(\${$v}) ? (\${$v}['url']??'') : wp_get_attachment_url(\${$v})); ?>\" alt=\"<?php echo esc_attr(is_array(\${$v}) ? (\${$v}['alt']??'') : ''); ?>\" loading=\"lazy\">\n".$indent."\t</figure>\n".$indent."<?php endif; ?>\n";
                }
                if('id'===$img_mode){
                    return $indent."<?php \${$v} = {$getter}; if (\${$v}) : ?>\n".$indent."\t<figure class=\"acf-".esc_attr($name)."\">\n".$indent."\t\t<?php echo wp_get_attachment_image(is_array(\${$v}) ? (\${$v}['ID']??0) : \${$v}, 'large', false, array('loading'=>'lazy')); ?>\n".$indent."\t</figure>\n".$indent."<?php endif; ?>\n";
                }
                return $indent."<?php \${$v} = {$getter}; if (\${$v}) : ?>\n".$indent."\t<figure class=\"acf-".esc_attr($name)."\">\n".$indent."\t\t<?php echo wp_get_attachment_image(is_array(\${$v}) ? \${$v}['ID'] : \${$v}, 'large', false, array('loading'=>'lazy','alt'=>esc_attr(is_array(\${$v}) ? (\${$v}['alt']??'') : ''))); ?>\n".$indent."\t</figure>\n".$indent."<?php endif; ?>\n";
            case 'gallery':
                $s=$indent."<?php \${$v} = {$getter}; if (\${$v}) : ?>\n".$indent."\t<div class=\"acf-gallery--".esc_attr($name)."\">\n";
                $s.=$indent."\t\t<?php foreach ((array) \${$v} as \${$v}_item) : ?>\n";
                $s.=$indent."\t\t\t<figure class=\"acf-gallery__item\"><?php echo wp_get_attachment_image(is_array(\${$v}_item) ? (\${$v}_item['ID'] ?? 0) : \${$v}_item, 'large', false, array('loading' => 'lazy')); ?></figure>\n";
                $s.=$indent."\t\t<?php endforeach; ?>\n".$indent."\t</div>\n".$indent."<?php endif; ?>\n"; return $s;
            case 'file':
                return $indent."<?php \${$v} = {$getter}; if (\${$v}) : ?>\n".$indent."<a class=\"acf-".esc_attr($name)."\" href=\"<?php echo esc_url(is_array(\${$v}) ? (\${$v}['url'] ?? '') : wp_get_attachment_url(\${$v})); ?>\"><?php echo esc_html(is_array(\${$v}) ? (\${$v}['title'] ?? __('Download file', 'acf-craftstudio')) : get_the_title(\${$v})); ?></a>\n".$indent."<?php endif; ?>\n";
            case 'wysiwyg':
                return $indent."<?php \${$v} = {$getter}; if (\${$v}) : ?>\n".$indent."<div class=\"acf-".esc_attr($name)." entry-content\"><?php echo wp_kses_post(\${$v}); ?></div>\n".$indent."<?php endif; ?>\n";
            case 'link':
                return $indent."<?php \${$v} = {$getter}; if (!empty(\${$v}['url'])) : ?>\n".$indent."<a class=\"acf-".esc_attr($name)."\" href=\"<?php echo esc_url(\${$v}['url']); ?>\"<?php echo !empty(\${$v}['target']) ? ' target=\"'.esc_attr(\${$v}['target']).'\" rel=\"noopener\"' : ''; ?>><?php echo esc_html(!empty(\${$v}['title']) ? \${$v}['title'] : '".esc_attr($label)."'); ?></a>\n".$indent."<?php endif; ?>\n";
            case 'url': case 'email':
                $prefix = $type==='email' ? "mailto:" : "";
                return $indent."<?php \${$v} = {$getter}; if (\${$v}) : ?>\n".$indent."<a class=\"acf-".esc_attr($name)."\" href=\"<?php echo esc_url('{$prefix}' . esc_html(\${$v})); ?>\"><?php echo esc_html(\${$v}); ?></a>\n".$indent."<?php endif; ?>\n";
            case 'select': case 'checkbox': case 'radio': case 'button_group':
                return $indent."<?php \${$v} = {$getter}; if (\${$v}) : ?>\n".$indent."<p class=\"acf-".esc_attr($name)."\">".(is_array($f['choices']??null)?"<?php echo esc_html(is_array(\${$v}) ? implode(', ', array_map('esc_html', (array)\${$v})) : \${$v}); ?>":"<?php echo esc_html(\${$v}); ?>")."</p>\n".$indent."<?php endif; ?>\n";
            case 'range':
                return $indent."<?php \${$v} = {$getter}; if (\${$v} !== '' && \${$v} !== null) : ?>\n".$indent."<p class=\"acf-".esc_attr($name)."\"><?php echo esc_html(\${$v}); ?></p>\n".$indent."<?php endif; ?>\n";
            case 'color_picker':
                return $indent."<?php \${$v} = {$getter}; if (\${$v}) : ?>\n".$indent."<p class=\"acf-".esc_attr($name)."\"><span class=\"acf-color__swatch\" style=\"background-color:<?php echo esc_attr(\${$v}); ?>\"></span> <code><?php echo esc_html(\${$v}); ?></code></p>\n".$indent."<?php endif; ?>\n";
            case 'date_picker': case 'date_time_picker': case 'time_picker':
                return $indent."<?php \${$v} = {$getter}; if (\${$v}) : ?>\n".$indent."<p class=\"acf-".esc_attr($name)."\"><time><?php echo esc_html(\${$v}); ?></time></p>\n".$indent."<?php endif; ?>\n";
            case 'icon_picker':
                return $indent."<?php \${$v} = {$getter}; if (\${$v}) : \$acfcs_icon = is_array(\${$v}) ? (\${$v}['value'] ?? '') : \${$v}; ?>\n".$indent."\t<span class=\"acf-icon <?php echo esc_attr(\$acfcs_icon); ?>\" aria-hidden=\"true\"></span>\n".$indent."<?php endif; ?>\n";
            case 'true_false':
                return $indent."<?php if (".$getter.") : ?>\n".$indent."\t<span class=\"acf-".esc_attr($name)."\">".esc_html($label)."</span>\n".$indent."<?php endif; ?>\n";
            case 'textarea':
                return $indent."<?php \${$v} = {$getter}; if (\${$v}) : ?>\n".$indent."<p class=\"acf-".esc_attr($name)."\">". "<?php echo nl2br(esc_html(\${$v})); ?></p>\n".$indent."<?php endif; ?>\n";
            case 'relationship': case 'post_object':
                $s=$indent."<?php \${$v} = {$getter}; if (\${$v}) : ?>\n".$indent."\t<ul class=\"acf-".esc_attr($name)."\">\n";
                $s.=$indent."\t\t<?php foreach ((array) \${$v} as \${$v}_item) : \${$v}_post = is_object(\${$v}_item) ? \${$v}_item : get_post(\${$v}_item); if (\${$v}_post) : ?>\n";
                $s.=$indent."\t\t\t<li><a href=\"<?php echo esc_url(get_permalink(\${$v}_post)); ?>\"><?php echo esc_html(\${$v}_post->post_title); ?></a></li>\n";
                $s.=$indent."\t\t<?php endif; endforeach; ?>\n".$indent."\t</ul>\n".$indent."<?php endif; ?>\n"; return $s;
            case 'page_link':
                $s=$indent."<?php \${$v} = {$getter}; if (\${$v}) : ?>\n".$indent."\t<ul class=\"acf-".esc_attr($name)."\">\n";
                $s.=$indent."\t\t<?php foreach ((array) \${$v} as \${$v}_link) : \$acfcs_link_id = url_to_postid(\${$v}_link); ?>\n";
                $s.=$indent."\t\t\t<li><a href=\"<?php echo esc_url(\${$v}_link); ?>\"><?php echo esc_html(\$acfcs_link_id ? get_the_title(\$acfcs_link_id) : \${$v}_link); ?></a></li>\n";
                $s.=$indent."\t\t<?php endforeach; ?>\n".$indent."\t</ul>\n".$indent."<?php endif; ?>\n"; return $s;
            case 'taxonomy':
                $s=$indent."<?php \${$v} = {$getter}; if (\${$v}) : ?>\n".$indent."\t<ul class=\"acf-".esc_attr($name)."\">\n";
                $s.=$indent."\t\t<?php foreach ((array) \${$v} as \${$v}_term) : \${$v}_term_obj = is_object(\${$v}_term) ? \${$v}_term : get_term((int) \${$v}_term); if (\${$v}_term_obj && !is_wp_error(\${$v}_term_obj)) : \${$v}_link = get_term_link(\${$v}_term_obj); if (!is_wp_error(\${$v}_link)) : ?>\n";
                $s.=$indent."\t\t\t<li><a href=\"<?php echo esc_url(\${$v}_link); ?>\"><?php echo esc_html(\${$v}_term_obj->name); ?></a></li>\n";
                $s.=$indent."\t\t<?php endif; endif; endforeach; ?>\n".$indent."\t</ul>\n".$indent."<?php endif; ?>\n"; return $s;
            case 'user':
                return $indent."<?php \${$v} = {$getter}; if (\${$v}) : ?>\n".$indent."\t<a class=\"acf-".esc_attr($name)."\" href=\"<?php echo esc_url(get_author_posts_url(is_array(\${$v}) ? (\${$v}['ID'] ?? 0) : (is_object(\${$v}) ? \${$v}->ID : (int) \${$v}))); ?>\"><?php echo esc_html(is_array(\${$v}) ? (\${$v}['display_name'] ?? '') : (is_object(\${$v}) ? \${$v}->display_name : get_the_author_meta('display_name', (int) \${$v}))); ?></a>\n".$indent."<?php endif; ?>\n";
            case 'oembed':
                return $indent."<?php \${$v} = {$getter}; if (\${$v}) : ?>\n".$indent."<div class=\"acf-".esc_attr($name)." embed\"><?php echo wp_kses(\${$v}, array('iframe' => array('src' => true, 'width' => true, 'height' => true, 'title' => true, 'frameborder' => true, 'allow' => true, 'allowfullscreen' => true, 'loading' => true), 'blockquote' => array('class' => true, 'cite' => true), 'a' => array('href' => true, 'target' => true, 'rel' => true))); ?></div>\n".$indent."<?php endif; ?>\n";
            case 'google_map':
                return $indent."<?php \${$v} = {$getter}; if (\${$v}) : ?>\n".$indent."\t<div class=\"acf-".esc_attr($name)." google-map\" data-lat=\"<?php echo esc_attr(\${$v}['lat'] ?? ''); ?>\" data-lng=\"<?php echo esc_attr(\${$v}['lng'] ?? ''); ?>\"><?php echo esc_html(\${$v}['address'] ?? ''); ?></div>\n".$indent."\t<?php // Map JS: enqueue Google Maps JS API (or Leaflet) and initialize .google-map[data-lat][data-lng] with data-initialized=\"true\". ?>\n".$indent."<?php endif; ?>\n";
            case 'message': case 'tab': case 'accordion': case 'separator':
                return '';
            case 'clone': // ACF clone: flatten sub handling
                $s="";
                foreach(($f['sub_fields']??array()) as $sf){ $s.=$this->field_snippet($sf,$depth,$ctx); }
                return $s!=='' ? $s : $indent."<?php // clone field '{$n}' — fields resolved at runtime ?>\n";
            default: // text, number, etc.
                $tag = (preg_match('/head|title/i',$name)) ? 'h2' : 'p';
                return $indent."<?php \${$v} = {$getter}; if (\${$v} !== '' && \${$v} !== null) : ?>\n".$indent."<{$tag} class=\"acf-".esc_attr($name)."\">". "<?php echo esc_html(\${$v}); ?></{$tag}>\n".$indent."<?php endif; ?>\n";
        }
    }

    /** Flexible content partials map: layout slug => file content. */
    public function flexible_partials($group){
        $out=array();
        foreach(($group['fields']??array()) as $f){
            if(($f['type']??'')!=='flexible_content') continue;
            $fname = (string) ($f['name'] ?? '');
            foreach(($f['layouts']??array()) as $layout){
                $lname=$layout['name']??sanitize_title($layout['label']??'layout');
                // Partials are included inside the dispatcher's have_rows() loop,
                // so getters must be get_sub_field() (depth 1), not get_field().
                $body=$this->generate_for_fields($layout['sub_fields']??array(),'flex-content',1);
                $out['template-parts/flexible/'.$lname.'.php']="<?php\n/** Flexible layout: ".($layout['label']??$lname)." (field: ".$fname.") */\ndefined('ABSPATH')||exit;\n?>\n".$body;
            }
            if(!empty($f['layouts']) && !isset($out['template-parts/flexible/dispatcher.php'])){
                $out['template-parts/flexible/dispatcher.php']="<?php\n/** Dispatcher for flexible field '".$fname."'. */\ndefined('ABSPATH')||exit;\nif (function_exists('have_rows') && have_rows('".$fname."')) :\n while (have_rows('".$fname."')) : the_row();\n  \$acfcs_layout = get_row_layout();\n  \$acfcs_part = get_stylesheet_directory() . '/template-parts/flexible/' . \$acfcs_layout . '.php';\n  if (file_exists(\$acfcs_part)) { include \$acfcs_part; }\n endwhile;\nendif;\n";
            }
        }
        return $out;
    }

    /** Map static HTML to ACF suggestions: headings, images, links, embeds, backgrounds, repeated blocks. */
    public function map_html($html,$opts=array()){
        $opts=is_array($opts)?$opts:array();
        $prev_opts=$this->gen_opts;
        $map_img_ret = $opts['image_return'] ?? 'array';
        $this->gen_opts=array('image_return'=>in_array($map_img_ret,array('array','url','id'),true)?$map_img_ret:'array');
        $suggestions=array(); $fields=array(); $i=0;
        $add=function($name,$type,$label,$note) use (&$fields,&$suggestions,&$i){
            $i++; $name=sanitize_key($name); if($name==='') $name='field_'.$i;
            if(preg_match('/^\d/',$name)) $name='field_'.$name;
            foreach($fields as $ex){ if($ex['name']===$name){ $name.='_'.$i; break; } }
            $fields[]=array('name'=>$name,'type'=>$type,'label'=>$label);
            $suggestions[]=$note;
        };
        // Explicit {field} or {field:custom_name} placeholders typed/pasted by the user.
        if(preg_match_all('/\{(text|image|link|repeater)(?::([a-z0-9_\-]+))?\}/i',$html,$m,PREG_SET_ORDER)){
            $seen=array();
            foreach($m as $x){
                $tok=strtolower($x[1]);
                $custom=!empty($x[2])?sanitize_key($x[2]):'';
                $dedupe_key=$tok.':'.$custom;
                if(isset($seen[$dedupe_key])) continue; $seen[$dedupe_key]=true;
                if('text'===$tok) $add($custom?:'text_field','text',$custom?ucwords(str_replace('_',' ',$custom)):'Text','{'.$tok.($custom?':'.$custom:'').'} placeholder → text field (esc_html).');
                elseif('image'===$tok) $add($custom?:'image','image',$custom?ucwords(str_replace('_',' ',$custom)):'Image','{'.$tok.($custom?':'.$custom:'').'} placeholder → image field (wp_get_attachment_image, lazy).');
                elseif('link'===$tok) $add($custom?:'link','link',$custom?ucwords(str_replace('_',' ',$custom)):'Link','{'.$tok.($custom?':'.$custom:'').'} placeholder → link field (esc_url + esc_html).');
                elseif('repeater'===$tok){
                    $rname=$custom?:'items';
                    $fields[]=array('name'=>$rname,'type'=>'repeater','label'=>ucwords(str_replace('_',' ',$rname)),'sub_fields'=>array(array('name'=>'item_text','type'=>'text','label'=>'Item Text')));
                    $suggestions[]='{'.$tok.($custom?':'.$custom:'').'} placeholder → '.ucwords(str_replace('_',' ',$rname)).' repeater (item_text sub-field).';
                }
            }
        }
        if(preg_match_all('/<h[1-4]\b[^>]*>(.*?)<\/h[1-4]>/is',$html,$m,PREG_SET_ORDER)){
            foreach($m as $x){ $t=wp_strip_all_tags($x[1]); if(trim($t)!=='') $add($t,'text',$t,'Heading "'.mb_substr(trim($t),0,60).'" → text field (esc_html).'); }
        }
        if(preg_match_all('/<img\b([^>]*)>/i',$html,$m,PREG_SET_ORDER)){
            $idx_img=0;
            foreach($m as $im){
                $idx_img++;
                $alt_txt = preg_match('/\balt\s*=\s*([\'"])(.*?)\1/i', $im[1], $am) ? trim(wp_strip_all_tags($am[2])) : '';
                $src_txt = preg_match('/\bsrc\s*=\s*([\'"])(.*?)\1/i', $im[1], $sm) ? basename($sm[2]) : '';
                $fname   = '' !== $alt_txt ? $alt_txt : (count($m) > 1 ? 'image_' . $idx_img : 'image');
                $flabel  = '' !== $alt_txt ? $alt_txt : (count($m) > 1 ? 'Image ' . $idx_img : 'Image');
                $add($fname,'image',$flabel,'Image'.($src_txt?' ('.$src_txt.')':'').' → ACF image field; use wp_get_attachment_image() with lazy loading.');
            }
        }
        if(preg_match_all('/<figcaption\b[^>]*>(.*?)<\/figcaption>/is',$html,$m,PREG_SET_ORDER)){
            foreach($m as $x){ $t=trim(wp_strip_all_tags($x[1])); if(''!==$t) $add('caption','text','Caption','Figcaption "'.mb_substr($t,0,40).'" → text field (esc_html).'); }
        }
        if(preg_match_all('/background-image\s*:\s*url\(([^)]+)\)/i',$html,$m,PREG_SET_ORDER)){
            foreach($m as $bg){
                $bg_file = basename(trim($bg[1], " \t\n\r\0\x0B'\""));
                $add('background_image','image','Background Image','CSS background-image'.($bg_file?' ('.$bg_file.')':'').' → image field.');
            }
        }
        if(preg_match_all('/<a\b([^>]*)>(.*?)<\/a>/is',$html,$m,PREG_SET_ORDER)){
            foreach($m as $x){ $t=wp_strip_all_tags($x[2]); if(trim($t)!=='') $add($t,'link',$t,'Link "'.mb_substr(trim($t),0,40).'" → ACF link field (esc_url + esc_html).'); }
        }
        if(preg_match_all('/<button\b[^>]*>(.*?)<\/button>/is',$html,$m,PREG_SET_ORDER)){
            foreach($m as $x){ $t=wp_strip_all_tags($x[1]); if(trim($t)!=='') $add($t,'link',$t,'Button "'.mb_substr(trim($t),0,40).'" → ACF link field styled as a button (esc_url + esc_html).'); }
        }
        if(preg_match('/<blockquote\b/i',$html)){
            $add('quote_text','wysiwyg','Blockquote','Blockquote → WYSIWYG field (wp_kses_post). Keep <cite> as plain text inside it.');
        }
        if(preg_match('/<iframe\b[^>]*(youtube\.com|youtu\.be|vimeo\.com)/i',$html)){
            $add('video_embed','oembed','Video Embed','YouTube/Vimeo iframe → oEmbed field (wp_kses escaped).');
        } elseif(preg_match('/<video\b/i',$html)){
            $add('video_url','url','Video URL','<video> tag → URL or File field; self-hosted files via wp_get_attachment_url().');
        }
        if(preg_match_all('/<li\b[^>]*>(.*?)<\/li>/is',$html,$lm)){
            $n=count($lm[0]);
            if($n>=2){
                $fields[]=array('name'=>'list_items','type'=>'repeater','label'=>'List Items','sub_fields'=>array(array('name'=>'item_text','type'=>'text','label'=>'Item Text')));
                $suggestions[]='List ×'.$n.' detected — added a List Items Repeater (item_text sub-field).';
            }
        }
        if(preg_match_all('/<(?:p|li|div|article|section)\b[^>]*>/i',$html,$m)){ $n=count($m[0]); if($n>=3) $suggestions[]='Repeated blocks ×'.$n.' detected — consider a Repeater with text/image/link sub-fields.'; }
        if(preg_match_all('/<form\b/i',$html,$m)){ $suggestions[]='Form detected — use a form plugin or Contact Form 7; do not hand-roll submissions.'; }
        $snippet=$this->generate_for_fields($fields);
        $this->gen_opts=$prev_opts;
        return array('fields'=>$fields,'suggestions'=>$suggestions,'snippet'=>$snippet);
    }

    /** Single-quoted PHP string literal. */
    private function php_str($s){ return "'" . str_replace(array("\\","'"), array("\\\\","\\'"), (string)$s) . "'"; }

    /**
     * ACF PRO Options Page / Sub-Page registration snippet (acf_add_options_page / acf_add_options_sub_page).
     * Generation only — the snippet activates on PRO sites.
     */
    public function options_page_snippet($o){
        $page_title  = sanitize_text_field($o['page_title'] ?? 'Site Options');
        if('' === $page_title) $page_title = 'Site Options';
        $menu_title  = sanitize_text_field($o['menu_title'] ?? '');
        if('' === $menu_title) $menu_title = $page_title;
        $menu_slug   = sanitize_title($o['menu_slug'] ?? $page_title);
        $cap         = sanitize_key($o['capability'] ?? 'manage_options');
        if(!in_array($cap, array('manage_options','edit_posts','edit_pages','read'), true)) $cap = 'manage_options';
        if('' === $menu_slug) $menu_slug = 'site-options';
        $parent_slug = sanitize_title($o['parent_slug'] ?? '');
        $icon_url    = sanitize_text_field($o['icon_url'] ?? '');
        $position    = isset($o['position']) && '' !== trim((string)$o['position']) ? (string)(int)$o['position'] : '';
        $updated_msg = sanitize_text_field($o['updated_message'] ?? '');
        $redirect    = !empty($o['redirect']);

        $t = $this->php_str($page_title); $m = $this->php_str($menu_title); $s = $this->php_str($menu_slug); $c = $this->php_str($cap);
        $args_lines = array(
            "\t\t'page_title' => {$t},",
            "\t\t'menu_title' => {$m},",
            "\t\t'menu_slug'  => {$s},",
            "\t\t'capability' => {$c},",
        );

        if ( '' !== $parent_slug ) {
            $args_lines[] = "\t\t'parent_slug' => " . $this->php_str( $parent_slug ) . ",";
            $fn = 'acf_add_options_sub_page';
            $comment = "// ACF PRO: register an options sub-page. Add to your theme's functions.php (or inc/).\n";
        } else {
            $fn = 'acf_add_options_page';
            $args_lines[] = "\t\t'redirect'   => " . ( $redirect ? 'true' : 'false' ) . ",";
            if ( '' !== $icon_url ) {
                $args_lines[] = "\t\t'icon_url'   => " . $this->php_str( $icon_url ) . ",";
            }
            if ( '' !== $position ) {
                $args_lines[] = "\t\t'position'   => " . $position . ",";
            }
            $comment = "// ACF PRO: register an options page. Add to your theme's functions.php (or inc/).\n";
        }

        if ( '' !== $updated_msg ) {
            $args_lines[] = "\t\t'updated_message' => " . $this->php_str( $updated_msg ) . ",";
        }

        return $comment
            . "add_action('acf/init', function() {\n"
            . "\tif (!function_exists('{$fn}')) { return; } // PRO only\n\n"
            . "\t{$fn}(array(\n"
            . implode("\n", $args_lines) . "\n"
            . "\t));\n"
            . "});\n";
    }

    /**
     * ACF PRO front-end form snippet (acf_form).
     * $o: target (new_post|post|options), groups (comma keys or 'all'), submit text.
     */
    public function front_form_snippet($o){
        $target = $o['target'] ?? 'new_post';
        if(!in_array($target, array('new_post','post','options'), true)) $target = 'new_post';
        $submit = sanitize_text_field($o['submit'] ?? 'Save');
        if('' === $submit) $submit = 'Save';
        if('post' === $target) $id_expr = 'get_the_ID()';
        elseif('options' === $target) $id_expr = "'options'";
        else $id_expr = "'new_post'";
        $groups_raw = sanitize_text_field($o['groups'] ?? 'all');
        if('all' === strtolower($groups_raw) || '' === $groups_raw) {
            $groups_php = 'true';
        } else {
            $keys = array();
            foreach(explode(',', $groups_raw) as $k){ $k = trim($k); if('' !== $k) $keys[] = $this->php_str($k); }
            $groups_php = 'array(' . implode(', ', $keys) . ')';
        }
        $st = $this->php_str($submit);
        $new_post = '';
        if ( 'new_post' === $target ) {
            $new_post = "\t\t'new_post'     => array(\n"
                . "\t\t\t'post_type'   => 'post',\n"
                . "\t\t\t'post_status' => 'publish',\n"
                . "\t\t),\n";
        }

        return "// ACF PRO front-end form — two parts.\n"
            . "// 1) REQUIRED at the very top of the template, before get_header()/output:\n"
            . "if (!is_admin() && function_exists('acf_form_head')) {\n"
            . "\tacf_form_head();\n"
            . "}\n\n"
            . "// 2) Place this where the form should render:\n"
            . "if (function_exists('acf_form')) { // PRO only\n"
            . "\tacf_form(array(\n"
            . "\t\t'post_id'      => {$id_expr},\n"
            . $new_post
            . "\t\t'field_groups' => {$groups_php},\n"
            . "\t\t'submit_value' => {$st},\n"
            . "\t));\n"
            . "}\n";
    }

    /**
     * Write a generated PRO snippet into the active theme (overwrite-guarded).
     * $rel is a theme-relative path like inc/acfcs-options-page.php.
     */
    public function write_pro_snippet($code,$rel,$force=false){
        $path=$this->scaffolder->safe_theme_path($rel);
        if(''===$path) return new WP_Error('acfcs_bad_path',__('Could not resolve a safe theme path.','acf-craftstudio'));
        $contents = (0===strpos(ltrim((string)$code),'<?php')) ? $code : "<?php\n// Generated by ACF CraftStudio. Activate per the notice in wp-admin.\n" . $code;
        return $this->scaffolder->put_file($path,$contents,$force);
    }

    /**
     * Export a field group (with nested fields) as pretty JSON, acf-json style.
     * Post IDs are stripped; returns WP_Error when the group is missing.
     */
    public function group_json($group_key){
        $g=$this->find_group($group_key);
        if(!$g) return new WP_Error('acfcs_no_group',__('Field group not found.','acf-craftstudio'));
        $group=function_exists('acf_get_field_group')?acf_get_field_group($g['key']):$g;
        if(!is_array($group)) $group=$g;
        if(empty($group['fields']) && !empty($g['fields'])) $group['fields']=$g['fields'];
        if(empty($group['fields'])){ $fields=function_exists('acf_get_fields')?acf_get_fields($g):array(); if(is_array($fields) && !empty($fields)) $group['fields']=$fields; }
        // Match ACF's own acf-json export: official prep strips group-level
        // runtime keys; strip_runtime_keys() deep-cleans field/sub_field junk
        // (ID, value, _valid, parent, menu_order…) that ACF's non-recursive
        // field prep misses. Without this the file breaks local-JSON loading.
        if(function_exists('acf_prepare_field_group_for_export')) $group=acf_prepare_field_group_for_export($group);
        $group=$this->strip_runtime_keys($group);
        $json=wp_json_encode($group,JSON_PRETTY_PRINT|JSON_UNESCAPED_SLASHES);
        return is_string($json)?$json:new WP_Error('acfcs_json_failed',__('Could not encode group JSON.','acf-craftstudio'));
    }

    /**
     * Recursively remove runtime-only keys so the JSON matches what ACF
     * itself writes into acf-json/ (field ID/value/_valid/parent etc.).
     */
    private function strip_runtime_keys($v){
        if(!is_array($v)) return $v;
        foreach(array('ID','id','_valid','_name','_prepare','prefix','value','local','local_file','modified','parent') as $k) unset($v[$k]);
        foreach($v as $k2=>$val) $v[$k2]=$this->strip_runtime_keys($val);
        return $v;
    }

    /**
     * Compare a field group's DB state with its acf-json/ file.
     *
     * Returns array(status, file): status is one of
     * in_sync | drift | missing | unreadable.
     */
    public function group_drift($group_key){
        $json=$this->group_json($group_key);
        if(is_wp_error($json)) return $json;
        $db=json_decode($json,true);
        if(!is_array($db)||empty($db['key'])) return new WP_Error('acfcs_bad_json',__('Could not decode group JSON.','acf-craftstudio'));
        $file=trailingslashit(get_stylesheet_directory()).'acf-json/'.sanitize_file_name($db['key']).'.json';
        if(!file_exists($file)) return array('status'=>'missing','file'=>$file);
        $disk=json_decode((string)@file_get_contents($file),true); // phpcs:ignore
        if(!is_array($disk)) return array('status'=>'unreadable','file'=>$file);
        return array('status'=>$this->canonical_group($db)===$this->canonical_group($disk)?'in_sync':'drift','file'=>$file);
    }

    /**
     * Canonicalize a decoded group array for drift comparison: sort assoc keys,
     * recurse, and drop volatile keys (post IDs, timestamps, ordering).
     */
    private function canonical_group($v){
        if(!is_array($v)) return $v;
        $is_list = array_keys($v) === range(0, count($v) - 1);
        foreach($v as $k=>$val) $v[$k]=$this->canonical_group($val);
        if(!$is_list){
            ksort($v);
            foreach(array('ID','id','modified','menu_order','parent','active','local') as $dk) unset($v[$dk]);
        }
        return $v;
    }

    /**
     * Validate every *.json file in the theme's acf-json/ folder: decodability,
     * required group keys, filename↔key match, location presence, and
     * field key/name uniqueness (recursing into sub_fields and layouts).
     *
     * @return array{dir:string,exists:bool,files:array<int,array{file:string,issues:array,ok:bool}>}
     */
    public function validate_json_dir(){
        $dir=trailingslashit(get_stylesheet_directory()).'acf-json';
        $out=array('dir'=>$dir,'exists'=>is_dir($dir),'files'=>array());
        if(!$out['exists']) return $out;
        foreach((array)glob($dir.'/*.json') as $file){
            $issues=$this->validate_group_json_file($file);
            $out['files'][]=array('file'=>'acf-json/'.basename($file),'issues'=>$issues,'ok'=>empty($issues));
        }
        return $out;
    }

    /**
     * Validate one acf-json group file. Returns array of
     * array(severity,message) — empty when clean.
     */
    public function validate_group_json_file($file){
        $issues=array();
        $raw=@file_get_contents($file); // phpcs:ignore
        if(false===$raw || ''===trim((string)$raw)){
            return array(array('severity'=>'error','message'=>__('File is empty or unreadable.','acf-craftstudio')));
        }
        $data=json_decode($raw,true);
        if(!is_array($data) || isset($data[0])){
            return array(array('severity'=>'error','message'=>__('Not valid JSON, or not a single group object.','acf-craftstudio')));
        }
        foreach(array('key','title') as $req){
            if(empty($data[$req]) || !is_string($data[$req])){
                $issues[]=array('severity'=>'error','message'=>sprintf(/* translators: %s: text */ __('Missing or invalid "%s".','acf-craftstudio'),$req));
            }
        }
        if(array_key_exists('fields',$data) && !is_array($data['fields'])){
            $issues[]=array('severity'=>'error','message'=>__('"fields" must be an array.','acf-craftstudio'));
        }
        if(isset($data['fields']) && is_array($data['fields']) && empty($data['fields'])){
            $issues[]=array('severity'=>'warning','message'=>__('Group has no fields.','acf-craftstudio'));
        }
        if(empty($data['location']) || !is_array($data['location'])){
            $issues[]=array('severity'=>'warning','message'=>__('No location rules — this group will never display.','acf-craftstudio'));
        }
        if(!empty($data['key']) && is_string($data['key']) && basename($file,'.json')!==$data['key']){
            $issues[]=array('severity'=>'warning','message'=>sprintf(/* translators: %s: text */ __('Filename does not match group key "%s".','acf-craftstudio'),$data['key']));
        }
        if(isset($data['fields']) && is_array($data['fields'])){
            $fkeys=array(); $fnames=array(); $fmissing=array();
            $this->field_identifier_audit($data['fields'],$fkeys,$fnames,$fmissing);
            foreach(array_count_values($fkeys) as $k=>$n){
                if($n>1) $issues[]=array('severity'=>'error','message'=>sprintf(/* translators: 1: text, 2: number */ __('Duplicate field key "%1$s" shared by %2$d fields.','acf-craftstudio'),$k,$n));
            }
            foreach(array_count_values($fnames) as $k=>$n){
                if($n>1) $issues[]=array('severity'=>'warning','message'=>sprintf(/* translators: %s: text */ __('Duplicate field name "%s".','acf-craftstudio'),$k));
            }
            foreach(array_slice($fmissing,0,5) as $mm){
                $issues[]=array('severity'=>'warning','message'=>sprintf(/* translators: %s: text */ __('Field %s.','acf-craftstudio'),$mm));
            }
            if(count($fmissing)>5){
                $issues[]=array('severity'=>'warning','message'=>sprintf(/* translators: %d: number */ __('%d more fields missing key/name.','acf-craftstudio'),count($fmissing)-5));
            }
        }
        return $issues;
    }

    /**
     * Recursively collect field keys/names (and missing-identifier notes)
     * from a fields array, descending into sub_fields and flexible layouts.
     */
    private function field_identifier_audit($fields,&$keys,&$names,&$missing){
        foreach((array)$fields as $f){
            if(!is_array($f)) continue;
            $label=(isset($f['name'])&&is_string($f['name'])&&''!==$f['name'])?$f['name']:(isset($f['key'])&&is_string($f['key'])?$f['key']:'(unnamed)');
            if(empty($f['key'])||!is_string($f['key'])) $missing[]=$label.' — missing "key"';
            if(empty($f['name'])||!is_string($f['name'])) $missing[]=$label.' — missing "name"';
            if(!empty($f['key'])&&is_string($f['key'])) $keys[]=$f['key'];
            if(!empty($f['name'])&&is_string($f['name'])) $names[]=$f['name'];
            if(!empty($f['sub_fields'])&&is_array($f['sub_fields'])) $this->field_identifier_audit($f['sub_fields'],$keys,$names,$missing);
            if(!empty($f['layouts'])&&is_array($f['layouts'])){
                foreach($f['layouts'] as $lay){
                    if(is_array($lay) && !empty($lay['sub_fields']) && is_array($lay['sub_fields'])) $this->field_identifier_audit($lay['sub_fields'],$keys,$names,$missing);
                }
            }
        }
    }

    /**
     * Health-check a field group's location rules: flags groups that can
     * never display (empty location) or reference unregistered post types,
     * taxonomies, or blocks. Accepts a decoded group array (DB or JSON).
     *
     * @return array<int,array{severity:string,message:string}>
     */
    public function group_health($group){
        $issues=array();
        if(!is_array($group)) return $issues;
        $loc=isset($group['location'])&&is_array($group['location'])?$group['location']:array();
        if(empty($loc)){ return array(array('severity'=>'warning','message'=>__('No location rules — this group never displays.','acf-craftstudio'))); }
        $post_types=function_exists('get_post_types')?get_post_types():array();
        $taxonomies=function_exists('get_taxonomies')?get_taxonomies():array();
        $blocks=null;
        global $wp_block_types;
        if(is_array($wp_block_types) && !empty($wp_block_types)){ $blocks=array_keys($wp_block_types); }
        elseif(class_exists('WP_Block_Type_Registry')){
            $reg=WP_Block_Type_Registry::get_instance();
            if($reg && method_exists($reg,'get_all_registered')) $blocks=array_keys($reg->get_all_registered());
        }
        foreach($loc as $or_group){
            foreach((array)$or_group as $rule){
                if(!is_array($rule)) continue;
                $param=isset($rule['param'])?(string)$rule['param']:'';
                $value=isset($rule['value'])?$rule['value']:'';
                if(!is_string($value)||''===$value) continue;
                if('post_type'===$param && !in_array($value,$post_types,true)){
                    $issues[]=array('severity'=>'warning','message'=>sprintf(/* translators: %s: text */ __('Location targets unregistered post type "%s".','acf-craftstudio'),$value));
                } elseif(('post_taxonomy'===$param||'taxonomy'===$param) && !in_array($value,$taxonomies,true)){
                    $issues[]=array('severity'=>'warning','message'=>sprintf(/* translators: %s: text */ __('Location targets unregistered taxonomy "%s".','acf-craftstudio'),$value));
                } elseif('block'===$param && is_array($blocks) && !in_array($value,$blocks,true)){
                    $issues[]=array('severity'=>'notice','message'=>sprintf(/* translators: %s: text */ __('Location targets unregistered block "%s".','acf-craftstudio'),$value));
                }
            }
        }
        return $issues;
    }

    /**
     * Save a group's JSON into the active theme's acf-json/ folder
     * (local-sync file named <group-key>.json). Overwrite-guarded.
     */
    public function save_group_json($group_key,$force=false){
        $json=$this->group_json($group_key);
        if(is_wp_error($json)) return $json;
        $data=json_decode($json,true);
        $fname=sanitize_file_name($data['key']??'group').'.json';
        $dir=get_stylesheet_directory().'/acf-json';
        return $this->scaffolder->put_file($dir.'/'.$fname,$json,$force);
    }

    /**
     * Summarize a decoded group JSON for the import preview card: title, key,
     * recursive field count + type histogram, location-rule count, and whether
     * a group with the same key already exists.
     */
    public function summarize_group_json($data){
        if(!is_array($data)) return new WP_Error('acfcs_bad_json',__('JSON must decode to a group object.','acf-craftstudio'));
        $fields=isset($data['fields'])&&is_array($data['fields'])?$data['fields']:array();
        $count=0; $types=array();
        $this->count_field_types($fields,$count,$types);
        $loc=isset($data['location'])&&is_array($data['location'])?$data['location']:array();
        $loc_rules=0;
        foreach($loc as $or_group){ foreach((array)$or_group as $rule){ if(is_array($rule)) $loc_rules++; } }
        $exists=null;
        foreach($this->field_groups() as $g){
            if(($g['key']??'')===($data['key']??'')){ $exists=$g['title']??$g['key']; break; }
        }
        return array(
            'key'=>(string)($data['key']??''),
            'title'=>(string)($data['title']??($data['key']??'')),
            'fields'=>$count,
            'types'=>$types,
            'locations'=>$loc_rules,
            'exists'=>$exists,
        );
    }

    /** Recursively count fields and tally their types. */
    private function count_field_types($fields,&$count,&$types){
        foreach((array)$fields as $f){
            if(!is_array($f)) continue;
            $count++;
            $t=isset($f['type'])&&is_string($f['type'])?$f['type']:'unknown';
            $types[$t]=($types[$t]??0)+1;
            if(!empty($f['sub_fields'])&&is_array($f['sub_fields'])) $this->count_field_types($f['sub_fields'],$count,$types);
            if(!empty($f['layouts'])&&is_array($f['layouts'])){
                foreach($f['layouts'] as $lay){
                    if(is_array($lay) && !empty($lay['sub_fields']) && is_array($lay['sub_fields'])) $this->count_field_types($lay['sub_fields'],$count,$types);
                }
            }
        }
    }

    /**
     * Import a field group from decoded JSON via ACF's official importer.
     * $data: group array with key/title/fields (acf-json style).
     * Returns array(id,key,title) or WP_Error.
     */
    public function import_group_json($data){
        if(!function_exists('acf_import_field_group')) return new WP_Error('acfcs_no_acf',__('ACF is not active.','acf-craftstudio'));
        if(!is_array($data) || empty($data['key']) || !is_string($data['key'])) return new WP_Error('acfcs_bad_json',__('JSON must be a field group object with a "key".','acf-craftstudio'));
        if(isset($data['fields']) && !is_array($data['fields'])) return new WP_Error('acfcs_bad_json',__('Group "fields" must be an array.','acf-craftstudio'));
        unset($data['ID']);
        $id=acf_import_field_group($data);
        if(!$id) return new WP_Error('acfcs_import_failed',__('ACF could not import this group (check key/title/fields).','acf-craftstudio'));
        return array('id'=>(int)$id,'key'=>$data['key'],'title'=>$data['title']??$data['key']);
    }

    /** Write flexible partials into active theme. */
    public function write_flexible_partials($group_key,$force=false){
        $g=$this->find_group($group_key); if(!$g) return new WP_Error('acfcs_no_group',__('Field group not found.','acf-craftstudio'));
        $partials=$this->flexible_partials($g); if(empty($partials)) return new WP_Error('acfcs_no_flex',__('No Flexible Content field in this group.','acf-craftstudio'));
        $results=array();
        foreach($partials as $rel=>$contents){
            $path=$this->scaffolder->safe_theme_path($rel);
            $r=$this->scaffolder->put_file($path,$contents,$force);
            if(is_wp_error($r)) return $r;
            $results[]=array('file'=>$rel,'status'=>$r['status']);
        }
        return array('files'=>$results);
    }

    /** AJAX handlers are in views via admin-post; this exposes generators. */
    public function generate_snippet($group_key,$opts=array()){ return $this->generate_for_group($group_key,$opts); }

    /**
     * Normalize a raw admin POST into generator options (shared by both buttons).
     *
     * @param array $post Raw $_POST.
     * @return array
     */
    public function normalize_options( $post ) {
        $post = is_array( $post ) ? $post : array();

        return array(
            'image_return'     => sanitize_key( wp_unslash( $post['image_return'] ?? 'array' ) ),
            'partial_name'     => sanitize_text_field( wp_unslash( $post['partial_name'] ?? '' ) ),
            'strictness'       => sanitize_key( wp_unslash( $post['strictness'] ?? 'standard' ) ),
            'include_escaping' => ! empty( $post['include_escaping'] ),
            'include_empty'    => ! empty( $post['include_empty'] ),
            'include_reset'    => ! empty( $post['include_reset'] ),
            'loop_type'        => sanitize_key( wp_unslash( $post['loop_type'] ?? 'single' ) ),
            'posts_per_page'   => isset( $post['posts_per_page'] ) ? absint( wp_unslash( $post['posts_per_page'] ) ) : 6,
            'post_type'        => sanitize_key( wp_unslash( $post['post_type'] ?? '' ) ),
            'orderby'          => sanitize_key( wp_unslash( $post['q_orderby'] ?? 'date' ) ),
            'order'            => sanitize_key( wp_unslash( $post['q_order'] ?? 'DESC' ) ),
        );
    }
}
