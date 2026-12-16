<?php
/**
 * WordPress Database Storage Class
 *
 * WordPress database storage using wpdb for compatibility with WordPress infrastructure.
 * Works with WordPress wpdb, MySQL wpdb polyfill, or SQLite wpdb subclass.
 */

namespace PersonalCRM;

// Database classes and BaseStorage are now in wp-app
// They're loaded via wp-app's autoload system

require_once __DIR__ . '/group.php';
require_once __DIR__ . '/person.php';

if ( class_exists( '\PersonalCRM\Storage' ) ) {
    return;
}

class Storage extends \WpApp\BaseStorage {

	/**
	 * Update the groups table when new group settings are introduced.
	 */
	public function update_groups_schema() {
		$schema = $this->get_schema();
		$table_name = $this->wpdb->prefix . 'personal_crm_groups';
		$charset_collate = $this->wpdb->get_charset_collate();

		return $this->dbdelta( array(
			"CREATE TABLE $table_name (\n{$schema['personal_crm_groups']}\n) $charset_collate;",
		) );
	}

    /**
     * Get database schema
     */
    public function get_schema() {
        return array(
            'personal_crm_groups' => "
                id bigint(20) unsigned NOT NULL AUTO_INCREMENT,
                slug varchar(100) NOT NULL,
                parent_id bigint(20) unsigned DEFAULT NULL,
                group_name varchar(255) NOT NULL,
                activity_url_prefix varchar(255) DEFAULT '',
                type varchar(50) DEFAULT 'team',
                display_icon varchar(10) DEFAULT '',
                sort_order int DEFAULT 0,
                include_events_in_parent tinyint(1) DEFAULT 1,
                is_default tinyint(1) DEFAULT 0,
                created_at datetime DEFAULT CURRENT_TIMESTAMP,
                updated_at datetime DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
                PRIMARY KEY (id),
                UNIQUE KEY unique_slug (slug),
                KEY idx_parent_id (parent_id),
                KEY idx_team_type (type),
                KEY idx_team_default (is_default),
                KEY idx_sort_order (parent_id, sort_order)
            ",
            'personal_crm_people' => "
                id bigint(20) unsigned NOT NULL AUTO_INCREMENT,
                username varchar(100) NOT NULL,
                name varchar(255) NOT NULL,
                nickname varchar(255) DEFAULT '',
                role varchar(255) DEFAULT '',
                email varchar(255) DEFAULT '',
                birthday varchar(20) DEFAULT '',
                company_anniversary varchar(20) DEFAULT '',
                partner varchar(255) DEFAULT '',
                partner_birthday varchar(20) DEFAULT '',
                location varchar(255) DEFAULT '',
                timezone varchar(100) DEFAULT '',
                github varchar(100) DEFAULT '',
                `linear` varchar(100) DEFAULT '',
                wordpress varchar(100) DEFAULT '',
                linkedin varchar(100) DEFAULT '',
                website varchar(255) DEFAULT '',
                new_company varchar(255) DEFAULT '',
                new_company_website varchar(255) DEFAULT '',
                deceased_date varchar(20) DEFAULT '',
                left_company tinyint(1) DEFAULT 0,
                deceased tinyint(1) DEFAULT 0,
                kids longtext,
                github_repos longtext,
                personal_events longtext,
                notes longtext,
                created_at datetime DEFAULT CURRENT_TIMESTAMP,
                updated_at datetime DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
                PRIMARY KEY (id),
                UNIQUE KEY unique_username (username),
                KEY idx_people_username (username)
            ",
            'personal_crm_events' => "
                id bigint(20) unsigned NOT NULL AUTO_INCREMENT,
                group_id bigint(20) unsigned NOT NULL,
                type varchar(50) NOT NULL,
                name varchar(255) NOT NULL,
                description text DEFAULT '',
                start_date varchar(20) NOT NULL,
                end_date varchar(20) DEFAULT '',
                location varchar(255) DEFAULT '',
                created_at datetime DEFAULT CURRENT_TIMESTAMP,
                updated_at datetime DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
                PRIMARY KEY (id),
                KEY idx_events_group_id (group_id),
                KEY idx_events_type (type),
                KEY idx_events_start_date (start_date)
            ",
            'personal_crm_group_links' => "
                id bigint(20) unsigned NOT NULL AUTO_INCREMENT,
                group_id bigint(20) unsigned NOT NULL,
                link_name varchar(100) NOT NULL,
                link_url text NOT NULL,
                created_at datetime DEFAULT CURRENT_TIMESTAMP,
                PRIMARY KEY (id),
                KEY idx_group_links_group_id (group_id),
                UNIQUE KEY unique_group_link (group_id, link_name)
            ",
            'personal_crm_people_links' => "
                id bigint(20) unsigned NOT NULL AUTO_INCREMENT,
                person_id bigint(20) unsigned NOT NULL,
                link_name varchar(100) NOT NULL,
                link_url text NOT NULL,
                created_at datetime DEFAULT CURRENT_TIMESTAMP,
                PRIMARY KEY (id),
                KEY idx_people_links_person_id (person_id),
                UNIQUE KEY unique_person_link (person_id, link_name)
            ",
            'personal_crm_event_links' => "
                id bigint(20) unsigned NOT NULL AUTO_INCREMENT,
                event_id bigint(20) unsigned NOT NULL,
                link_name varchar(100) NOT NULL,
                link_url text NOT NULL,
                created_at datetime DEFAULT CURRENT_TIMESTAMP,
                PRIMARY KEY (id),
                KEY idx_event_links_event_id (event_id),
                UNIQUE KEY unique_event_link (event_id, link_name)
            ",
            'personal_crm_people_groups' => "
                id bigint(20) unsigned NOT NULL AUTO_INCREMENT,
                person_id bigint(20) unsigned NOT NULL,
                group_id bigint(20) unsigned NOT NULL,
                created_at datetime DEFAULT CURRENT_TIMESTAMP,
                PRIMARY KEY (id),
                UNIQUE KEY unique_person_group (person_id, group_id),
                KEY idx_person_groups_person (person_id),
                KEY idx_person_groups_group (group_id)
            ",
            'personal_crm_people_groups_history' => "
                id bigint(20) unsigned NOT NULL AUTO_INCREMENT,
                person_id bigint(20) unsigned NOT NULL,
                group_id bigint(20) unsigned NOT NULL,
                created_at datetime NOT NULL,
                left_at datetime NOT NULL,
                PRIMARY KEY (id),
                KEY idx_history_person (person_id),
                KEY idx_history_group (group_id),
                KEY idx_history_dates (created_at, left_at)
            ",
            'personal_crm_notes' => "
                id bigint(20) unsigned NOT NULL AUTO_INCREMENT,
                person_id bigint(20) unsigned NOT NULL,
                note_text longtext NOT NULL,
                created_at datetime DEFAULT CURRENT_TIMESTAMP,
                updated_at datetime DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
                PRIMARY KEY (id),
                KEY idx_notes_person_id (person_id),
                KEY idx_notes_created_at (created_at)
            "
        );
    }

    /**
     * ==================================================
     * GROUP HIERARCHY METHODS
     * ==================================================
     */

    /**
     * Get child groups of a parent group
     */
    public function get_child_groups( $group_id ) {
        return $this->wpdb->get_results( $this->wpdb->prepare(
            "SELECT * FROM {$this->wpdb->prefix}personal_crm_groups
             WHERE parent_id = %d
             ORDER BY sort_order, group_name",
            $group_id
        ), ARRAY_A );
    }

    /**
     * Get all descendant groups recursively
     */
    public function get_all_descendant_groups( $group_id ) {
        $descendants = array();
        $children = $this->get_child_groups( $group_id );

        foreach ( $children as $child ) {
            $descendants[] = $child;
            $descendants = array_merge( $descendants, $this->get_all_descendant_groups( $child['id'] ) );
        }

        return $descendants;
    }

    /**
     * Get parent group
     */
    public function get_parent_group( $group_id ) {
        return $this->wpdb->get_row( $this->wpdb->prepare(
            "SELECT * FROM {$this->wpdb->prefix}personal_crm_groups
             WHERE id = (SELECT parent_id FROM {$this->wpdb->prefix}personal_crm_groups WHERE id = %d)",
            $group_id
        ), ARRAY_A );
    }

    /**
     * ==================================================
     * PEOPLE-GROUPS M:N METHODS
     * ==================================================
     */

    /**
     * Get members of a group (optionally including child groups)
     */
    public function get_group_members( $group_id, $include_children = true ) {
        $group_ids = array( $group_id );

        if ( $include_children ) {
            $descendants = $this->get_all_descendant_groups( $group_id );
            foreach ( $descendants as $desc ) {
                $group_ids[] = $desc['id'];
            }
        }

        $placeholders = implode( ',', array_fill( 0, count( $group_ids ), '%d' ) );

        $results = $this->wpdb->get_results( $this->wpdb->prepare(
            "SELECT DISTINCT p.*
             FROM {$this->wpdb->prefix}personal_crm_people p
             INNER JOIN {$this->wpdb->prefix}personal_crm_people_groups pg ON p.id = pg.person_id
             WHERE pg.group_id IN ($placeholders)
             ORDER BY p.name",
            $group_ids
        ), ARRAY_A );

        $people = array();
        foreach ( $results as $person ) {
            $username = $person['username'];
            $person_obj = $this->get_person( $username );
            if ( $person_obj ) {
                $people[ $username ] = $person_obj;
            }
        }

        return $people;
    }

    /**
     * Add person to group
     */
    public function add_person_to_group( $person_id, $group_id, $created_at = 'default' ) {
        // Check if already exists
        $existing = $this->wpdb->get_var( $this->wpdb->prepare(
            "SELECT id FROM {$this->wpdb->prefix}personal_crm_people_groups
             WHERE person_id = %d AND group_id = %d",
            $person_id, $group_id
        ) );

        if ( $existing ) {
            return true; // Already exists
        }

        $data = array(
            'person_id' => $person_id,
            'group_id' => $group_id
        );
        $format = array( '%d', '%d' );

        if ( $created_at !== 'default' ) {
            $data['created_at'] = $created_at;
            $format[] = $created_at === null ? 'NULL' : '%s';
        }

        return $this->wpdb->insert(
            $this->wpdb->prefix . 'personal_crm_people_groups',
            $data,
            $format
        );
    }

    /**
     * Update group membership created_at date
     */
    public function update_group_membership_date( $person_id, $group_id, $created_at ) {
        return $this->wpdb->update(
            $this->wpdb->prefix . 'personal_crm_people_groups',
            array( 'created_at' => $created_at ),
            array(
                'person_id' => $person_id,
                'group_id' => $group_id
            ),
            array( '%s' ),
            array( '%d', '%d' )
        );
    }

    /**
     * Move a group membership to history (when person leaves a group)
     */
    public function move_membership_to_history( $person_id, $group_id, $left_at ) {
        // Get the current membership to preserve the join date
        $membership = $this->wpdb->get_row( $this->wpdb->prepare(
            "SELECT created_at FROM {$this->wpdb->prefix}personal_crm_people_groups
             WHERE person_id = %d AND group_id = %d",
            $person_id, $group_id
        ) );

        if ( ! $membership ) {
            return false;
        }

        // Insert into history
        $result = $this->wpdb->insert(
            $this->wpdb->prefix . 'personal_crm_people_groups_history',
            array(
                'person_id' => $person_id,
                'group_id' => $group_id,
                'created_at' => $membership->created_at,
                'left_at' => $left_at
            ),
            array( '%d', '%d', '%s', '%s' )
        );

        if ( $result ) {
            // Remove from current memberships
            $this->wpdb->delete(
                $this->wpdb->prefix . 'personal_crm_people_groups',
                array(
                    'person_id' => $person_id,
                    'group_id' => $group_id
                ),
                array( '%d', '%d' )
            );
        }

        return $result;
    }

    /**
     * Remove person from group
     */
    public function remove_person_from_group( $person_id, $group_id ) {
        return $this->wpdb->delete(
            $this->wpdb->prefix . 'personal_crm_people_groups',
            array(
                'person_id' => $person_id,
                'group_id' => $group_id
            ),
            array( '%d', '%d' )
        );
    }

    /**
     * Get all groups a person belongs to (current and historical)
     */
    public function get_person_groups( $person_id ) {
        // Get current memberships
        $current = $this->wpdb->get_results( $this->wpdb->prepare(
            "SELECT g.*, pg.created_at as group_joined_date, NULL as group_left_date
             FROM {$this->wpdb->prefix}personal_crm_groups g
             INNER JOIN {$this->wpdb->prefix}personal_crm_people_groups pg ON g.id = pg.group_id
             WHERE pg.person_id = %d",
            $person_id
        ), ARRAY_A );

        // Get historical memberships
        $historical = $this->wpdb->get_results( $this->wpdb->prepare(
            "SELECT g.*, pgh.created_at as group_joined_date, pgh.left_at as group_left_date
             FROM {$this->wpdb->prefix}personal_crm_groups g
             INNER JOIN {$this->wpdb->prefix}personal_crm_people_groups_history pgh ON g.id = pgh.group_id
             WHERE pgh.person_id = %d",
            $person_id
        ), ARRAY_A );

        // Merge and sort by group name
        $all_groups = array_merge( $current, $historical );
        usort( $all_groups, function( $a, $b ) {
            return strcmp( $a['group_name'], $b['group_name'] );
        } );

        return $all_groups;
    }

    /**
     * Move person from one group to another
     */
    public function move_person( $person_id, $from_group_id, $to_group_id ) {
        $this->remove_person_from_group( $person_id, $from_group_id );
        return $this->add_person_to_group( $person_id, $to_group_id );
    }

    /**
     * Get all membership changes for a group (joins and leaves) with person details
     *
     * @param int $group_id The group ID
     * @param bool $include_children Include child groups
     * @return array Array of membership change events with person details
     */
    public function get_group_membership_history( $group_id, $include_children = true ) {
        $group_ids = array( $group_id );
        if ( $include_children ) {
            $descendant_groups = $this->get_all_descendant_groups( $group_id );
            foreach ( $descendant_groups as $descendant ) {
                $group_ids[] = $descendant['id'];
            }
        }

        $placeholders = implode( ',', array_fill( 0, count( $group_ids ), '%d' ) );
        $events = array();

        $current_members = $this->wpdb->get_results( $this->wpdb->prepare(
            "SELECT p.username, p.name, p.nickname, p.new_company, p.new_company_website,
                    pg.created_at as date, g.group_name, g.id as group_id, 'join' as event_type,
                    NULL as left_date
             FROM {$this->wpdb->prefix}personal_crm_people_groups pg
             INNER JOIN {$this->wpdb->prefix}personal_crm_people p ON pg.person_id = p.id
             INNER JOIN {$this->wpdb->prefix}personal_crm_groups g ON pg.group_id = g.id
             WHERE pg.group_id IN ($placeholders)",
            ...$group_ids
        ), ARRAY_A );

        foreach ( $current_members as $member ) {
            if ( ! empty( $member['date'] ) ) {
                $events[] = $member;
            }
        }

        $historical_joins = $this->wpdb->get_results( $this->wpdb->prepare(
            "SELECT p.username, p.name, p.nickname, p.new_company, p.new_company_website,
                    pgh.created_at as date, g.group_name, g.id as group_id, 'join' as event_type,
                    pgh.left_at as left_date
             FROM {$this->wpdb->prefix}personal_crm_people_groups_history pgh
             INNER JOIN {$this->wpdb->prefix}personal_crm_people p ON pgh.person_id = p.id
             INNER JOIN {$this->wpdb->prefix}personal_crm_groups g ON pgh.group_id = g.id
             WHERE pgh.group_id IN ($placeholders)",
            ...$group_ids
        ), ARRAY_A );

        foreach ( $historical_joins as $join ) {
            if ( ! empty( $join['date'] ) ) {
                $events[] = $join;
            }

            if ( $join['left_date'] ) {
                $events[] = array(
                    'username'             => $join['username'],
                    'name'                 => $join['name'],
                    'nickname'             => $join['nickname'],
                    'new_company'          => $join['new_company'],
                    'new_company_website'  => $join['new_company_website'],
                    'date'                 => $join['left_date'],
                    'group_name'           => $join['group_name'],
                    'group_id'             => $join['group_id'],
                    'event_type'           => 'leave',
                    'left_date'            => null,
                );
            }
        }

        usort( $events, function( $a, $b ) {
            return strcmp( $a['date'], $b['date'] );
        } );

        $deduplicated = array();
        $seen = array();
        foreach ( $events as $event ) {
            $date_only = substr( $event['date'], 0, 10 );
            $key = $event['username'] . '|' . $event['event_type'] . '|' . $event['group_id'] . '|' . $date_only;
            if ( ! isset( $seen[ $key ] ) ) {
                $deduplicated[] = $event;
                $seen[ $key ] = true;
            }
        }

        return $deduplicated;
    }

    /**
     * Format person data for API output (remove internal fields)
     */
    private function format_person_data( $row ) {
        // Remove database specific fields
        unset( $row['id'], $row['created_at'], $row['updated_at'] );

        // Decode JSON fields
        $row['kids'] = ! empty( $row['kids'] ) ? json_decode( $row['kids'], true ) : array();
        $row['github_repos'] = ! empty( $row['github_repos'] ) ? json_decode( $row['github_repos'], true ) : array();
        $row['personal_events'] = ! empty( $row['personal_events'] ) ? json_decode( $row['personal_events'], true ) : array();
        $row['notes'] = ! empty( $row['notes'] ) ? json_decode( $row['notes'], true ) : array();

        // Get links
        $person_id = $this->wpdb->get_var( $this->wpdb->prepare(
            "SELECT id FROM {$this->wpdb->prefix}personal_crm_people WHERE username = %s",
            $row['username']
        ) );
        $row['links'] = $person_id ? $this->get_person_links( $person_id ) : array();

        return $row;
    }

    /**
     * Get team configuration data
     */
    public function get_group( $group_slug ) {
        $group_row = $this->wpdb->get_row( $this->wpdb->prepare(
            "SELECT * FROM {$this->wpdb->prefix}personal_crm_groups WHERE slug = %s",
            $group_slug
        ), ARRAY_A );

        if ( ! $group_row ) {
            return null;
        }

        // Load links eagerly (cheap to load)
        $group_row['links'] = $this->get_group_links( $group_slug );

        // Return Group instance - members and events will be lazy loaded
        return new Group( $group_row, $this );
    }

    /**
     * Get group by ID
     */
    public function get_group_by_id( $group_id ) {
        $group = $this->wpdb->get_row( $this->wpdb->prepare(
            "SELECT * FROM {$this->wpdb->prefix}personal_crm_groups WHERE id = %d",
            $group_id
        ), ARRAY_A );

        if ( ! $group ) {
            return null;
        }

        return new Group( $group, $this );
    }

    /**
     * Get people by category
     */
    private function get_people_by_category( $group_slug, $category ) {
        $results = $this->wpdb->get_results( $this->wpdb->prepare(
            "SELECT * FROM {$this->wpdb->prefix}personal_crm_people WHERE team_slug = %s AND category = %s ORDER BY name",
            $group_slug, $category
        ), ARRAY_A );

        $people = array();
        foreach ( $results as $row ) {
            $username = $row['username'];
            $person_id = $row['id'];

            // Remove database specific fields
            unset( $row['id'], $row['username'], $row['team_slug'], $row['category'], $row['created_at'], $row['updated_at'] );

            // Get normalized links
            $row['links'] = $this->get_person_links( $person_id );

            // Convert JSON fields back to arrays
            $row['kids'] = json_decode( $row['kids'] ?: '[]', true );
            $row['github_repos'] = json_decode( $row['github_repos'] ?: '[]', true );
            $row['personal_events'] = json_decode( $row['personal_events'] ?: '[]', true );
            $row['notes'] = json_decode( $row['notes'] ?: '[]', true );

            // Convert boolean fields
            $row['left_company'] = (bool) $row['left_company'];
            $row['deceased'] = (bool) $row['deceased'];

            $people[$username] = $row;
        }

        return $people;
    }

    /**
     * Get group events by group ID
     *
     * @return Event[] Array of Event objects
     */
    public function get_group_events( $group_id ) {
        $results = $this->wpdb->get_results( $this->wpdb->prepare(
            "SELECT * FROM {$this->wpdb->prefix}personal_crm_events WHERE group_id = %d ORDER BY start_date",
            $group_id
        ), ARRAY_A );

        $events = array();
        foreach ( $results as $row ) {
            $row['links'] = $this->get_event_links( $row['id'] );
            $events[] = Event::from_team_event( $row );
        }

        return $events;
    }

    /**
     * Save a new event
     */
    public function save_event( $group_id, $event_data ) {
        $event_record = array(
            'group_id' => $group_id,
            'type' => $event_data['type'] ?? 'event',
            'name' => $event_data['name'] ?? '',
            'description' => $event_data['description'] ?? '',
            'start_date' => $event_data['start_date'] ?? '',
            'end_date' => $event_data['end_date'] ?? '',
            'location' => $event_data['location'] ?? '',
            'created_at' => current_time( 'mysql' ),
            'updated_at' => current_time( 'mysql' )
        );

        $result = $this->wpdb->insert(
            $this->wpdb->prefix . 'personal_crm_events',
            $event_record,
            array( '%d', '%s', '%s', '%s', '%s', '%s', '%s', '%s', '%s' )
        );

        if ( $result ) {
            $event_id = $this->wpdb->insert_id;

            // Save event links if provided
            if ( ! empty( $event_data['links'] ) ) {
                $this->save_event_links( $event_id, $event_data['links'] );
            }

            return $event_id;
        }

        return false;
    }

    /**
     * Update an existing event
     */
    public function update_event( $event_id, $event_data ) {
        $event_record = array(
            'type' => $event_data['type'] ?? 'event',
            'name' => $event_data['name'] ?? '',
            'description' => $event_data['description'] ?? '',
            'start_date' => $event_data['start_date'] ?? '',
            'end_date' => $event_data['end_date'] ?? '',
            'location' => $event_data['location'] ?? '',
            'updated_at' => current_time( 'mysql' )
        );

        $result = $this->wpdb->update(
            $this->wpdb->prefix . 'personal_crm_events',
            $event_record,
            array( 'id' => $event_id ),
            array( '%s', '%s', '%s', '%s', '%s', '%s', '%s' ),
            array( '%d' )
        );

        // Update event links
        if ( isset( $event_data['links'] ) ) {
            // Delete existing links
            $this->wpdb->delete(
                $this->wpdb->prefix . 'personal_crm_event_links',
                array( 'event_id' => $event_id ),
                array( '%d' )
            );

            // Save new links
            if ( ! empty( $event_data['links'] ) ) {
                $this->save_event_links( $event_id, $event_data['links'] );
            }
        }

        return $result !== false;
    }

    /**
     * Delete an event
     */
    public function delete_event( $event_id ) {
        // Delete event links first
        $this->wpdb->delete(
            $this->wpdb->prefix . 'personal_crm_event_links',
            array( 'event_id' => $event_id ),
            array( '%d' )
        );

        // Delete the event
        $result = $this->wpdb->delete(
            $this->wpdb->prefix . 'personal_crm_events',
            array( 'id' => $event_id ),
            array( '%d' )
        );

        return $result !== false;
    }

    /**
     * Get a single event by ID
     */
    public function get_event( $event_id ) {
        $event = $this->wpdb->get_row( $this->wpdb->prepare(
            "SELECT * FROM {$this->wpdb->prefix}personal_crm_events WHERE id = %d",
            $event_id
        ), ARRAY_A );

        if ( $event ) {
            $event['links'] = $this->get_event_links( $event_id );
        }

        return $event;
    }

    /**
     * Save group configuration data
     */
    public function save_group( $group_id, $config ) {
        $group_name = $config['group_name'] ?? $config['team_name'] ?? '';
		$include_events_in_parent = 1;
		if ( array_key_exists( 'include_events_in_parent', $config ) ) {
			$include_events_in_parent = (int) (bool) $config['include_events_in_parent'];
		} elseif ( $group_id ) {
			$stored_value = $this->wpdb->get_var( $this->wpdb->prepare(
				"SELECT include_events_in_parent FROM {$this->wpdb->prefix}personal_crm_groups WHERE id = %d",
				$group_id
			) );
			if ( $stored_value !== null ) {
				$include_events_in_parent = (int) $stored_value;
			}
		}

        // Generate slug from name
        $base_slug = sanitize_title( $group_name );
        $base_slug = str_replace( '-', '_', $base_slug );

        // Add parent prefix if this is a child group
        $parent_id = $config['parent_id'] ?? null;
        if ( ! empty( $parent_id ) ) {
            $parent = $this->get_group_by_id( $parent_id );
            if ( $parent ) {
                $new_slug = $parent->slug . '_' . $base_slug;
            } else {
                $new_slug = $base_slug;
            }
        } else {
            $new_slug = $base_slug;
        }

        // Get current slug for this group
        $current_slug = null;
        if ( $group_id ) {
            $current_slug = $this->wpdb->get_var( $this->wpdb->prepare(
                "SELECT slug FROM {$this->wpdb->prefix}personal_crm_groups WHERE id = %d",
                $group_id
            ) );
        }

        // Ensure slug uniqueness (but allow keeping the same slug for updates)
        if ( $new_slug !== $current_slug ) {
            $slug_counter = 1;
            $original_slug = $new_slug;
            $existing_slugs = $this->get_available_groups();
            while ( in_array( $new_slug, $existing_slugs, true ) ) {
                $new_slug = $original_slug . '_' . $slug_counter;
                $slug_counter++;
            }
        }

        $group_data = array(
            'slug' => $new_slug,
            'group_name' => $group_name,
            'activity_url_prefix' => $config['activity_url_prefix'] ?? '',
            'type' => Group::normalize_type( $config['type'] ?? 'team' ),
            'parent_id' => $parent_id,
            'display_icon' => $config['display_icon'] ?? '',
            'sort_order' => $config['sort_order'] ?? 0,
            'include_events_in_parent' => $include_events_in_parent,
            'is_default' => $config['default'] ?? 0,
            'updated_at' => current_time( 'mysql' )
        );

        // If slug changed, update child groups
        if ( $group_id && $current_slug && $new_slug !== $current_slug ) {
            $child_groups = $this->get_child_groups( $group_id );
            foreach ( $child_groups as $child ) {
                // Check if child slug starts with old parent slug
                if ( strpos( $child['slug'], $current_slug . '_' ) === 0 ) {
                    // Update child slug to use new parent slug
                    $child_suffix = substr( $child['slug'], strlen( $current_slug . '_' ) );
                    $new_child_slug = $new_slug . '_' . $child_suffix;

                    $this->wpdb->update(
                        $this->wpdb->prefix . 'personal_crm_groups',
                        array( 'slug' => $new_child_slug ),
                        array( 'id' => $child['id'] ),
                        array( '%s' ),
                        array( '%d' )
                    );
                }
            }
        }

        if ( $group_id ) {
            // Update existing group
            $this->wpdb->update(
                $this->wpdb->prefix . 'personal_crm_groups',
                $group_data,
                array( 'id' => $group_id ),
                array( '%s', '%s', '%s', '%s', '%d', '%s', '%d', '%d', '%d', '%s' ),
                array( '%d' )
            );
        } else {
            // Insert new group
            $group_data['created_at'] = current_time( 'mysql' );
            $this->wpdb->insert(
                $this->wpdb->prefix . 'personal_crm_groups',
                $group_data,
                array( '%s', '%s', '%s', '%s', '%d', '%s', '%d', '%d', '%d', '%s', '%s' )
            );
            $group_id = $this->wpdb->insert_id;
        }

        return $new_slug;
    }

    /**
     * Create a new group
     */
    public function create_group( $group_name, $group_slug, $group_type = 'team' ) {
        $existing_groups = $this->get_available_groups();
        if ( in_array( $group_slug, $existing_groups, true ) ) {
            return false;
        }

        $config = array(
            'group_name' => $group_name,
            'parent_id' => null,
            'activity_url_prefix' => '',
            'type' => $group_type,
            'display_icon' => '',
            'sort_order' => 0,
            'include_events_in_parent' => 1,
            'default' => empty( $existing_groups ) ? 1 : 0
        );

        return $this->save_group( null, $config );
    }

    /**
     * Save a single person (NEW: no group/category context)
     */
    public function save_person( $username, $person_data, $groups_with_dates = array() ) {
        // Check if person already exists
        $existing_id = $this->wpdb->get_var( $this->wpdb->prepare(
            "SELECT id FROM {$this->wpdb->prefix}personal_crm_people WHERE username = %s",
            $username
        ) );

        $data = array(
            'username' => $username,
            'name' => $person_data['name'] ?? '',
            'nickname' => $person_data['nickname'] ?? '',
            'role' => $person_data['role'] ?? '',
            'email' => $person_data['email'] ?? '',
            'birthday' => $person_data['birthday'] ?? '',
            'company_anniversary' => $person_data['company_anniversary'] ?? '',
            'partner' => $person_data['partner'] ?? '',
            'partner_birthday' => $person_data['partner_birthday'] ?? '',
            'location' => $person_data['location'] ?? '',
            'timezone' => $person_data['timezone'] ?? '',
            'github' => $person_data['github'] ?? '',
            'linear' => $person_data['linear'] ?? '',
            'wordpress' => $person_data['wordpress'] ?? '',
            'linkedin' => $person_data['linkedin'] ?? '',
            'website' => $person_data['website'] ?? '',
            'new_company' => $person_data['new_company'] ?? '',
            'new_company_website' => $person_data['new_company_website'] ?? '',
            'deceased_date' => $person_data['deceased_date'] ?? '',
            'left_company' => $person_data['left_company'] ?? 0,
            'deceased' => $person_data['deceased'] ?? 0,
            'kids' => wp_json_encode( $person_data['kids'] ?? array() ),
            'github_repos' => wp_json_encode( $person_data['github_repos'] ?? array() ),
            'personal_events' => wp_json_encode( $person_data['personal_events'] ?? array() ),
            'updated_at' => current_time( 'mysql' )
        );

        $format = array( '%s', '%s', '%s', '%s', '%s', '%s', '%s', '%s', '%s', '%s', '%s', '%s', '%s', '%s', '%s', '%s', '%s', '%s', '%s', '%d', '%d', '%s', '%s', '%s', '%s' );

        if ( $existing_id ) {
            $result = $this->wpdb->update(
                $this->wpdb->prefix . 'personal_crm_people',
                $data,
                array( 'id' => $existing_id ),
                $format,
                array( '%d' )
            );
            $person_id = $existing_id;
        } else {
            $data['created_at'] = current_time( 'mysql' );
            $result = $this->wpdb->insert(
                $this->wpdb->prefix . 'personal_crm_people',
                $data,
                array_merge( $format, array( '%s' ) )
            );
            $person_id = $this->wpdb->insert_id;
        }

        // Update group memberships if provided
        if ( ! empty( $groups_with_dates ) && $person_id ) {
            // Get existing current memberships
            $existing_current = $this->wpdb->get_results( $this->wpdb->prepare(
                "SELECT group_id, created_at FROM {$this->wpdb->prefix}personal_crm_people_groups WHERE person_id = %d",
                $person_id
            ), ARRAY_A );

            // Get existing historical memberships
            $existing_history = $this->wpdb->get_results( $this->wpdb->prepare(
                "SELECT group_id, created_at, left_at FROM {$this->wpdb->prefix}personal_crm_people_groups_history WHERE person_id = %d",
                $person_id
            ), ARRAY_A );

            $existing_dates = array();
            foreach ( $existing_current as $membership ) {
                $existing_dates[ $membership['group_id'] ] = array(
                    'joined' => $membership['created_at'],
                    'left' => null,
                );
            }
            foreach ( $existing_history as $membership ) {
                $existing_dates[ $membership['group_id'] ] = array(
                    'joined' => $membership['created_at'],
                    'left' => $membership['left_at'],
                );
            }

            // Remove existing memberships from both tables (we'll re-add them)
            $this->wpdb->delete(
                $this->wpdb->prefix . 'personal_crm_people_groups',
                array( 'person_id' => $person_id ),
                array( '%d' )
            );
            $this->wpdb->delete(
                $this->wpdb->prefix . 'personal_crm_people_groups_history',
                array( 'person_id' => $person_id ),
                array( '%d' )
            );

            // Process each group membership
            foreach ( $groups_with_dates as $group_id => $date_info ) {
                $created_at = null;
                $left_at = null;

                // Handle both old format (string) and new format (array)
                if ( is_array( $date_info ) ) {
                    $joined_date = $date_info['joined_date'] ?? null;
                    $left_date = $date_info['left_date'] ?? null;

                    if ( ! empty( $joined_date ) ) {
                        $created_at = $joined_date . ' 00:00:00';
                    } elseif ( isset( $existing_dates[ $group_id ]['joined'] ) ) {
                        $created_at = $existing_dates[ $group_id ]['joined'];
                    }

                    if ( ! empty( $left_date ) ) {
                        $left_at = $left_date . ' 00:00:00';
                    } elseif ( isset( $existing_dates[ $group_id ]['left'] ) ) {
                        $left_at = $existing_dates[ $group_id ]['left'];
                    }
                } else {
                    // Old format: single date string
                    if ( ! empty( $date_info ) ) {
                        $created_at = $date_info . ' 00:00:00';
                    } elseif ( isset( $existing_dates[ $group_id ]['joined'] ) ) {
                        $created_at = $existing_dates[ $group_id ]['joined'];
                    }
                }

                if ( $left_at ) {
                    // Person has left - add to history only
                    $this->wpdb->insert(
                        $this->wpdb->prefix . 'personal_crm_people_groups_history',
                        array(
                            'person_id' => $person_id,
                            'group_id' => $group_id,
                            'created_at' => $created_at ?: current_time( 'mysql' ),
                            'left_at' => $left_at
                        ),
                        array( '%d', '%d', '%s', '%s' )
                    );
                } else {
                    // Person is currently in group - add to current memberships
                    $this->add_person_to_group( $person_id, $group_id, $created_at );
                }
            }
        }

        // Handle links
        if ( isset( $person_data['links'] ) && $person_id ) {
            $this->save_person_links( $person_id, $person_data['links'] );
        }

        return $result;
    }

    /**
     * Delete a person entirely from the database
     */
    public function delete_person( $username ) {
        $person_id = $this->wpdb->get_var( $this->wpdb->prepare(
            "SELECT id FROM {$this->wpdb->prefix}personal_crm_people WHERE username = %s",
            $username
        ) );

        if ( ! $person_id ) {
            return false;
        }

        // Delete from people_groups junction table
        $this->wpdb->delete(
            $this->wpdb->prefix . 'personal_crm_people_groups',
            array( 'person_id' => $person_id ),
            array( '%d' )
        );

        // Delete from people table
        $result = $this->wpdb->delete(
            $this->wpdb->prefix . 'personal_crm_people',
            array( 'id' => $person_id ),
            array( '%d' )
        );

        return $result !== false;
    }

    /**
     * DEPRECATED: Legacy save_person for backwards compatibility
     * New code should use save_person($username, $person_data, $group_ids)
     */
    private function save_person_legacy( $group_slug, $username, $category, $person_data ) {
        // Get group_id from slug
        $group_id = $this->wpdb->get_var( $this->wpdb->prepare(
            "SELECT id FROM {$this->wpdb->prefix}personal_crm_groups WHERE slug = %s",
            $group_slug
        ) );

        if ( ! $group_id ) {
            return false;
        }

        // If category is not 'team_members', find subgroup
        if ( $category !== 'team_members' ) {
            $subgroup_slug = $group_slug . '_' . $category;
            $subgroup_id = $this->wpdb->get_var( $this->wpdb->prepare(
                "SELECT id FROM {$this->wpdb->prefix}personal_crm_groups WHERE slug = %s",
                $subgroup_slug
            ) );
            $group_id = $subgroup_id ?: $group_id;
        }

        return $this->save_person( $username, $person_data, array( $group_id ) );
    }

    /**
     * Save people for a category
     */
    private function save_people( $group_slug, $category, $people ) {
        foreach ( $people as $username => $person ) {
            $person_data = array(
                'username' => $username,
                'team_slug' => $group_slug,
                'category' => $category,
                'name' => $person['name'] ?? '',
                'nickname' => $person['nickname'] ?? '',
                'role' => $person['role'] ?? '',
                'email' => $person['email'] ?? '',
                'birthday' => $person['birthday'] ?? '',
                'company_anniversary' => $person['company_anniversary'] ?? '',
                'partner' => $person['partner'] ?? '',
                'partner_birthday' => $person['partner_birthday'] ?? '',
                'location' => $person['location'] ?? '',
                'timezone' => $person['timezone'] ?? '',
                'github' => $person['github'] ?? '',
                'linear' => $person['linear'] ?? '',
                'wordpress' => $person['wordpress'] ?? '',
                'linkedin' => $person['linkedin'] ?? '',
                'website' => $person['website'] ?? '',
                'new_company' => $person['new_company'] ?? '',
                'new_company_website' => $person['new_company_website'] ?? '',
                'deceased_date' => $person['deceased_date'] ?? '',
                'left_company' => $person['left_company'] ?? 0,
                'deceased' => $person['deceased'] ?? 0,
                'kids' => wp_json_encode( $person['kids'] ?? array() ),
                'github_repos' => wp_json_encode( $person['github_repos'] ?? array() ),
                'personal_events' => wp_json_encode( $person['personal_events'] ?? array() ),
                'created_at' => current_time( 'mysql' ),
                'updated_at' => current_time( 'mysql' )
            );

            $format = array( '%s', '%s', '%s', '%s', '%s', '%s', '%s', '%s', '%s', '%s', '%s', '%s', '%s', '%s', '%s', '%s', '%s', '%s', '%s', '%s', '%s', '%d', '%d', '%s', '%s', '%s', '%s', '%s' );

            $person_id = $this->wpdb->insert(
                $this->wpdb->prefix . 'personal_crm_people',
                $person_data,
                $format
            );

            if ( $person_id ) {
                $person_id = $this->wpdb->insert_id;
                $this->save_person_links( $person_id, $person['links'] ?? array() );
            }
        }
    }

    /**
     * Save events for a group
     */
    private function save_events( $group_slug, $events ) {
        foreach ( $events as $event ) {
            $event_data = array(
                'team_slug' => $group_slug,
                'type' => $event['type'] ?? 'event',
                'name' => $event['name'] ?? '',
                'description' => $event['description'] ?? '',
                'start_date' => $event['start_date'] ?? '',
                'end_date' => $event['end_date'] ?? '',
                'location' => $event['location'] ?? '',
                'created_at' => current_time( 'mysql' ),
                'updated_at' => current_time( 'mysql' )
            );

            $event_id = $this->wpdb->insert(
                $this->wpdb->prefix . 'personal_crm_events',
                $event_data,
                array( '%s', '%s', '%s', '%s', '%s', '%s', '%s', '%s', '%s' )
            );

            if ( $event_id ) {
                $event_id = $this->wpdb->insert_id;
                $this->save_event_links( $event_id, $event['links'] ?? array() );
            }
        }
    }

    /**
     * Get all available group slugs
     */
    public function get_available_groups( $top_level_only = false ) {
        if ( $top_level_only ) {
            return $this->wpdb->get_col( "SELECT slug FROM {$this->wpdb->prefix}personal_crm_groups WHERE parent_id IS NULL ORDER BY sort_order, slug" );
        }
        return $this->wpdb->get_col( "SELECT slug FROM {$this->wpdb->prefix}personal_crm_groups ORDER BY sort_order, slug" );
    }

    /**
     * Get all groups with hierarchical display names for autocomplete
     */
    public function get_all_groups_with_hierarchy() {
        $all_groups = $this->wpdb->get_results(
            "SELECT id, slug, group_name, display_icon, parent_id, sort_order
             FROM {$this->wpdb->prefix}personal_crm_groups
             ORDER BY sort_order, group_name",
            ARRAY_A
        );

        $groups_by_id = array();
        foreach ( $all_groups as $group ) {
            $groups_by_id[ $group['id'] ] = $group;
        }

        // Organize groups by parent
        $top_level = array();
        $children_by_parent = array();

        foreach ( $all_groups as $group ) {
            if ( $group['parent_id'] ) {
                if ( ! isset( $children_by_parent[ $group['parent_id'] ] ) ) {
                    $children_by_parent[ $group['parent_id'] ] = array();
                }
                $children_by_parent[ $group['parent_id'] ][] = $group;
            } else {
                $top_level[] = $group;
            }
        }

        // Build result with parents followed by their children
        $result = array();
        foreach ( $top_level as $parent_group ) {
            // Add parent
            $result[] = array(
                'id' => $parent_group['id'],
                'slug' => $parent_group['slug'],
                'hierarchical_name' => $parent_group['group_name'],
                'display_icon' => $parent_group['display_icon'] ?: '',
            );

            // Add children
            if ( isset( $children_by_parent[ $parent_group['id'] ] ) ) {
                foreach ( $children_by_parent[ $parent_group['id'] ] as $child_group ) {
                    $result[] = array(
                        'id' => $child_group['id'],
                        'slug' => $child_group['slug'],
                        'hierarchical_name' => $parent_group['group_name'] . ' → ' . $child_group['group_name'],
                        'display_icon' => $child_group['display_icon'] ?: '',
                    );
                }
            }
        }

        return $result;
    }

    /**
     * Get group name by slug
     */
    public function get_group_name( $group_slug ) {
        return $this->wpdb->get_var( $this->wpdb->prepare(
            "SELECT group_name FROM {$this->wpdb->prefix}personal_crm_groups WHERE slug = %s",
            $group_slug
        ) );
    }

    /**
     * Get group name by ID
     */
    public function get_group_name_by_id( $group_id ) {
        return $this->wpdb->get_var( $this->wpdb->prepare(
            "SELECT group_name FROM {$this->wpdb->prefix}personal_crm_groups WHERE id = %d",
            $group_id
        ) );
    }

    public function migrate_social_groups() {
        return $this->wpdb->update(
            $this->wpdb->prefix . 'personal_crm_groups',
            array( 'type' => 'group' ),
            array( 'type' => 'social' )
        );
    }

    /**
     * Get group type by slug
     */
    public function get_group_type( $group_slug ) {
        $type = $this->wpdb->get_var( $this->wpdb->prepare(
            "SELECT type FROM {$this->wpdb->prefix}personal_crm_groups WHERE slug = %s",
            $group_slug
        ) );
        return Group::normalize_type( $type );
    }

    /**
     * Get default group slug
     */
    public function get_default_group() {
        $slug = $this->wpdb->get_var( "SELECT slug FROM {$this->wpdb->prefix}personal_crm_groups WHERE is_default = 1 LIMIT 1" );
        return $slug ?: '';
    }

    /**
     * Set the default group
     */
    public function set_default_group( $slug ) {
        // Clear all default flags
        $this->wpdb->update(
            $this->wpdb->prefix . 'personal_crm_groups',
            array( 'is_default' => 0 ),
            array( 'is_default' => 1 ),
            array( '%d' ),
            array( '%d' )
        );

        // Set the new default if a slug is provided
        if ( ! empty( $slug ) ) {
            $this->wpdb->update(
                $this->wpdb->prefix . 'personal_crm_groups',
                array( 'is_default' => 1 ),
                array( 'slug' => $slug ),
                array( '%d' ),
                array( '%s' )
            );
        }
    }

    /**
     * Check if group exists
     */
    public function group_exists( $group_slug ) {
        $count = $this->wpdb->get_var( $this->wpdb->prepare(
            "SELECT COUNT(*) FROM {$this->wpdb->prefix}personal_crm_groups WHERE slug = %s",
            $group_slug
        ) );
        return (bool) $count;
    }

    /**
     * Delete a group and all its data
     */
    public function delete_group( $group_slug ) {
        return $this->wpdb->delete(
            $this->wpdb->prefix . 'personal_crm_groups',
            array( 'slug' => $group_slug ),
            array( '%s' )
        );
    }

    /**
     * Get HR feedback for a person
     * @deprecated Moved to A8cTeamStorage in a8c-team plugin
     */
    public function get_hr_feedback( $username, $month = null ) {
        trigger_error( 'get_hr_feedback() is deprecated. Use A8cTeamStorage from a8c-team plugin.', E_USER_DEPRECATED );
        return array();
    }

    /**
     * Save HR feedback for a person
     * @deprecated Moved to A8cTeamStorage in a8c-team plugin
     */
    public function save_hr_feedback( $username, $month, $data ) {
        trigger_error( 'save_hr_feedback() is deprecated. Use A8cTeamStorage from a8c-team plugin.', E_USER_DEPRECATED );
        return false;
    }

    /**
     * Get people count from group config
     */
    public function get_group_people_count( $group_slug ) {
        return (int) $this->wpdb->get_var( $this->wpdb->prepare(
            "SELECT COUNT(*) FROM {$this->wpdb->prefix}personal_crm_people WHERE team_slug = %s",
            $group_slug
        ) );
    }

    /**
     * Get all people names from group config for search purposes
     */
    public function get_group_people_names( $group_slug ) {
        $group_id = $this->wpdb->get_var( $this->wpdb->prepare(
            "SELECT id FROM {$this->wpdb->prefix}personal_crm_groups WHERE slug = %s",
            $group_slug
        ) );

        if ( ! $group_id ) {
            return array();
        }

        $results = $this->wpdb->get_results( $this->wpdb->prepare(
            "SELECT p.username, p.name
             FROM {$this->wpdb->prefix}personal_crm_people p
             INNER JOIN {$this->wpdb->prefix}personal_crm_people_groups pg ON p.id = pg.person_id
             WHERE pg.group_id = %d
             ORDER BY p.name",
            $group_id
        ), ARRAY_A );

        // Return as associative array username => data
        $people = array();
        foreach ( $results as $row ) {
            $people[$row['username']] = array(
                'name' => $row['name']
            );
        }

        return $people;
    }

    /**
     * Get a single person from a group
     */
    /**
     * Get person by username (NEW: no group context needed)
     */
    public function get_person( $username ) {
        $row = $this->wpdb->get_row( $this->wpdb->prepare(
            "SELECT * FROM {$this->wpdb->prefix}personal_crm_people WHERE username = %s",
            $username
        ), ARRAY_A );

        if ( ! $row ) {
            return null;
        }

        $person_id = $row['id'];

        $links = $this->get_person_links( $person_id );

        $person = new Person(
            $row['name'],
            $username,
            $links,
            $row['role'] ?? ''
        );

        $person->id = $person_id;

        $string_properties = array( 'email', 'birthday', 'company_anniversary', 'partner', 'partner_birthday', 'timezone', 'github', 'wordpress', 'linear', 'linkedin', 'website', 'new_company', 'new_company_website', 'deceased_date' );
        foreach ( $string_properties as $property ) {
            $person->$property = $row[$property] ?? '';
        }

        $person->notes = $this->get_person_notes( $person_id );
        $person->kids = json_decode( $row['kids'] ?: '[]', true );
        $person->github_repos = json_decode( $row['github_repos'] ?: '[]', true );
        $person->personal_events = json_decode( $row['personal_events'] ?: '[]', true );
        $person->groups = $this->get_person_groups( $person_id );

        $person->nickname = $row['nickname'] ?? '';
        $person->location = $row['location'] ?? '';
        $person->left_company = (bool) ( $row['left_company'] ?? 0 );
        $person->deceased = (bool) ( $row['deceased'] ?? 0 );

        return $person;
    }

    /**
     * Get all people (no group context)
     */
    public function get_all_people() {
        $results = $this->wpdb->get_results(
            "SELECT * FROM {$this->wpdb->prefix}personal_crm_people ORDER BY name",
            ARRAY_A
        );

        $people = array();
        foreach ( $results as $row ) {
            $username = $row['username'];
            $person = $this->get_person( $username );
            if ( $person ) {
                $people[ $username ] = $person;
            }
        }

        return $people;
    }

    /**
     * Get all people who are not assigned to any group
     */
    public function get_people_without_groups() {
        $results = $this->wpdb->get_results(
            "SELECT p.*
             FROM {$this->wpdb->prefix}personal_crm_people p
             LEFT JOIN {$this->wpdb->prefix}personal_crm_people_groups pg ON p.id = pg.person_id
             WHERE pg.id IS NULL
             ORDER BY p.name",
            ARRAY_A
        );

        $people = array();
        foreach ( $results as $row ) {
            $username = $row['username'];
            $person = $this->get_person( $username );
            if ( $person ) {
                $people[ $username ] = $person;
            }
        }

        return $people;
    }

    /**
     * Get multiple people by their usernames
     *
     * @param array $usernames Array of username strings
     * @return array Array of Person objects keyed by username
     */
    public function get_people_by_usernames( $usernames ) {
        if ( empty( $usernames ) ) {
            return array();
        }

        $usernames = array_map( 'sanitize_text_field', $usernames );
        $placeholders = implode( ',', array_fill( 0, count( $usernames ), '%s' ) );

        $results = $this->wpdb->get_results(
            $this->wpdb->prepare(
                "SELECT username FROM {$this->wpdb->prefix}personal_crm_people
                 WHERE username IN ($placeholders)
                 ORDER BY name",
                $usernames
            ),
            ARRAY_A
        );

        $people = array();
        foreach ( $results as $row ) {
            $username = $row['username'];
            $person = $this->get_person( $username );
            if ( $person ) {
                $people[ $username ] = $person;
            }
        }

        return $people;
    }

    /**
     * Save or update a group link
     */
    public function save_group_link( $group_id, $link_name, $link_url ) {
        // Check if link already exists
        $existing = $this->wpdb->get_var( $this->wpdb->prepare(
            "SELECT id FROM {$this->wpdb->prefix}personal_crm_group_links WHERE group_id = %d AND link_name = %s",
            $group_id,
            $link_name
        ) );

        if ( $existing ) {
            // Update existing link
            return $this->wpdb->update(
                $this->wpdb->prefix . 'personal_crm_group_links',
                array( 'link_url' => $link_url ),
                array( 'id' => $existing ),
                array( '%s' ),
                array( '%d' )
            ) !== false;
        } else {
            // Insert new link
            return $this->wpdb->insert(
                $this->wpdb->prefix . 'personal_crm_group_links',
                array(
                    'group_id' => $group_id,
                    'link_name' => $link_name,
                    'link_url' => $link_url,
                    'created_at' => current_time( 'mysql' )
                ),
                array( '%d', '%s', '%s', '%s' )
            ) !== false;
        }
    }

    /**
     * Delete a group link
     */
    public function delete_group_link( $group_id, $link_name ) {
        return $this->wpdb->delete(
            $this->wpdb->prefix . 'personal_crm_group_links',
            array(
                'group_id' => $group_id,
                'link_name' => $link_name
            ),
            array( '%d', '%s' )
        ) !== false;
    }

    /**
     * Get all links for a group
     */
    public function get_group_links_by_id( $group_id ) {
        $results = $this->wpdb->get_results( $this->wpdb->prepare(
            "SELECT link_name, link_url FROM {$this->wpdb->prefix}personal_crm_group_links WHERE group_id = %d ORDER BY link_name",
            $group_id
        ), ARRAY_A );

        $links = array();
        foreach ( $results as $row ) {
            $links[$row['link_name']] = $row['link_url'];
        }

        return $links;
    }

    /**
     * Get group links (DEPRECATED: use get_group_links_by_id instead)
     */
    private function get_group_links( $group_slug ) {
        // Get group_id from slug
        $group_id = $this->wpdb->get_var( $this->wpdb->prepare(
            "SELECT id FROM {$this->wpdb->prefix}personal_crm_groups WHERE slug = %s",
            $group_slug
        ) );

        if ( ! $group_id ) {
            return array();
        }

        return $this->get_group_links_by_id( $group_id );
    }

    /**
     * Save group links (DEPRECATED: batch operation, use save_group_link instead)
     */
    private function save_group_links( $group_slug, $links ) {
        // Get group_id from slug
        $group_id = $this->wpdb->get_var( $this->wpdb->prepare(
            "SELECT id FROM {$this->wpdb->prefix}personal_crm_groups WHERE slug = %s",
            $group_slug
        ) );

        if ( ! $group_id ) {
            return;
        }

        // Delete all existing links for this group
        $this->wpdb->delete(
            $this->wpdb->prefix . 'personal_crm_group_links',
            array( 'group_id' => $group_id ),
            array( '%d' )
        );

        // Insert new links
        if ( is_array( $links ) && ! empty( $links ) ) {
            foreach ( $links as $link_name => $link_url ) {
                $this->wpdb->insert(
                    $this->wpdb->prefix . 'personal_crm_group_links',
                    array(
                        'group_id' => $group_id,
                        'link_name' => $link_name,
                        'link_url' => $link_url,
                        'created_at' => current_time( 'mysql' )
                    ),
                    array( '%d', '%s', '%s', '%s' )
                );
            }
        }
    }

    /**
     * Get person links
     */
    private function get_person_links( $person_id ) {
        $results = $this->wpdb->get_results( $this->wpdb->prepare(
            "SELECT link_name, link_url FROM {$this->wpdb->prefix}personal_crm_people_links WHERE person_id = %d ORDER BY link_name",
            $person_id
        ), ARRAY_A );

        $links = array();
        foreach ( $results as $row ) {
            $links[$row['link_name']] = $row['link_url'];
        }

        return $links;
    }

    /**
     * Get person notes
     */
    private function get_person_notes( $person_id ) {
        $results = $this->wpdb->get_results( $this->wpdb->prepare(
            "SELECT id, note_text, created_at FROM {$this->wpdb->prefix}personal_crm_notes WHERE person_id = %d ORDER BY created_at DESC",
            $person_id
        ), ARRAY_A );

        $notes = array();
        foreach ( $results as $row ) {
            $notes[] = array(
                'id' => $row['id'],
                'text' => $row['note_text'],
                'date' => $row['created_at']
            );
        }

        return $notes;
    }

    /**
     * Get person ID from username
     */
    public function get_person_id( $username ) {
        return $this->wpdb->get_var( $this->wpdb->prepare(
            "SELECT id FROM {$this->wpdb->prefix}personal_crm_people WHERE username = %s",
            $username
        ) );
    }

    /**
     * Add a note to a person
     */
    public function add_person_note( $person_id, $note_text ) {
        return $this->wpdb->insert(
            $this->wpdb->prefix . 'personal_crm_notes',
            array(
                'person_id' => $person_id,
                'note_text' => $note_text,
                'created_at' => current_time( 'mysql' ),
                'updated_at' => current_time( 'mysql' )
            ),
            array( '%d', '%s', '%s', '%s' )
        );
    }

    /**
     * Update a note
     */
    public function update_person_note( $note_id, $note_text ) {
        return $this->wpdb->update(
            $this->wpdb->prefix . 'personal_crm_notes',
            array(
                'note_text' => $note_text,
                'updated_at' => current_time( 'mysql' )
            ),
            array( 'id' => $note_id ),
            array( '%s', '%s' ),
            array( '%d' )
        );
    }

    /**
     * Delete a note
     */
    public function delete_person_note( $note_id ) {
        return $this->wpdb->delete(
            $this->wpdb->prefix . 'personal_crm_notes',
            array( 'id' => $note_id ),
            array( '%d' )
        );
    }

    /**
     * Save person links
     */
    private function save_person_links( $person_id, $links ) {
        // Delete existing links
        $this->wpdb->delete(
            $this->wpdb->prefix . 'personal_crm_people_links',
            array( 'person_id' => $person_id ),
            array( '%d' )
        );

        // Insert new links
        if ( is_array( $links ) && ! empty( $links ) ) {
            foreach ( $links as $link_name => $link_url ) {
                $this->wpdb->insert(
                    $this->wpdb->prefix . 'personal_crm_people_links',
                    array(
                        'person_id' => $person_id,
                        'link_name' => $link_name,
                        'link_url' => $link_url,
                        'created_at' => current_time( 'mysql' )
                    ),
                    array( '%d', '%s', '%s', '%s' )
                );
            }
        }
    }

    /**
     * Get event links
     */
    private function get_event_links( $event_id ) {
        $results = $this->wpdb->get_results( $this->wpdb->prepare(
            "SELECT link_name, link_url FROM {$this->wpdb->prefix}personal_crm_event_links WHERE event_id = %d ORDER BY link_name",
            $event_id
        ), ARRAY_A );

        $links = array();
        foreach ( $results as $row ) {
            $links[$row['link_name']] = $row['link_url'];
        }

        return $links;
    }

    /**
     * Save event links
     */
    private function save_event_links( $event_id, $links ) {
        // Delete existing links
        $this->wpdb->delete(
            $this->wpdb->prefix . 'personal_crm_event_links',
            array( 'event_id' => $event_id ),
            array( '%d' )
        );

        // Insert new links
        if ( is_array( $links ) && ! empty( $links ) ) {
            foreach ( $links as $link_name => $link_url ) {
                $this->wpdb->insert(
                    $this->wpdb->prefix . 'personal_crm_event_links',
                    array(
                        'event_id' => $event_id,
                        'link_name' => $link_name,
                        'link_url' => $link_url,
                        'created_at' => current_time( 'mysql' )
                    ),
                    array( '%d', '%s', '%s', '%s' )
                );
            }
        }
    }

    /**
     * Migrate data from JSON files to WordPress database
     */
    public function migrate_from_json( $json_dir = null ) {
        if ( $json_dir === null ) {
            $json_dir = __DIR__ . '/../';
        }

        $json_files = glob( $json_dir . '*.json' );
        $migrated_groups = 0;

        foreach ( $json_files as $file ) {
            $basename = basename( $file, '.json' );

            if ( $basename === 'hr-feedback' || $basename === 'composer' || strpos( $basename, '.bak' ) !== false || strpos( $basename, 'bak-' ) !== false ) {
                continue;
            }

            $content = file_get_contents( $file );
            $config = json_decode( $content, true );

            if ( json_last_error() === JSON_ERROR_NONE && $config ) {
                $this->save_group( $basename, $config );
                $migrated_groups++;
            }
        }

        return $migrated_groups;
    }

    /**
     * Get wpdb instance for custom queries
     */
    public function get_wpdb() {
        return $this->wpdb;
    }
}
