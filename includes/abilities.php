<?php

namespace PersonalCRM;

/**
 * Register WordPress Abilities API abilities for Personal CRM.
 *
 * Requires the WordPress Abilities API plugin to be installed.
 * Silently no-ops if it is not available.
 */
function register_abilities() {
	if ( ! function_exists( 'wp_register_ability_category' ) || ! function_exists( 'wp_register_ability' ) ) {
		return;
	}

	add_action( 'wp_abilities_api_categories_init', __NAMESPACE__ . '\register_ability_categories' );
	add_action( 'wp_abilities_api_init', __NAMESPACE__ . '\register_crm_abilities' );
	add_filter( 'ai_assistant_ability_instructions', __NAMESPACE__ . '\ability_instructions', 10, 4 );
	add_filter( 'ai_assistant_ability_domains', __NAMESPACE__ . '\ability_domains' );
}

function ability_domains( $domains ) {
	$domains['personal-crm'] = 'people, contacts, CRM, persons, relationships';
	return $domains;
}

function ability_instructions( $instructions, $ability_id, $args, $result ) {
	$abilities_with_people = array( 'personal-crm/search-people', 'personal-crm/get-person', 'personal-crm/add-people', 'personal-crm/add-note' );

	if ( in_array( $ability_id, $abilities_with_people, true ) && ! empty( $result ) ) {
		$instructions = "Present each person's name as a markdown link using their url field, e.g. [Name](url).";
	}

	return $instructions;
}

function register_ability_categories() {
	wp_register_ability_category( 'personal-crm', array(
		'label'       => __( 'Personal CRM', 'personal-crm' ),
		'description' => __( 'Abilities for managing contacts, notes, and meetings in Personal CRM.', 'personal-crm' ),
	) );
}

/**
 * Explicit allowlist shared by profile schemas, serialization, and writes.
 * Internal IDs and collections managed by other abilities are excluded.
 */
function ability_profile_fields() {
	return array(
		'name' => array( 'schema' => array( 'type' => 'string', 'minLength' => 1 ), 'read' => true, 'create' => true, 'update' => true, 'sanitize' => 'sanitize_text_field' ),
		'nickname' => array( 'schema' => array( 'type' => 'string' ), 'read' => true, 'create' => true, 'update' => true, 'sanitize' => 'sanitize_text_field' ),
		'email' => array( 'schema' => array( 'type' => 'string' ), 'read' => true, 'create' => true, 'update' => true, 'sanitize' => 'sanitize_email' ),
		'role' => array( 'schema' => array( 'type' => 'string', 'description' => 'Job title or role' ), 'read' => true, 'create' => true, 'update' => true, 'sanitize' => 'sanitize_text_field' ),
		'location' => array( 'schema' => array( 'type' => 'string' ), 'read' => true, 'create' => true, 'update' => true, 'sanitize' => 'sanitize_text_field' ),
		'timezone' => array( 'schema' => array( 'type' => 'string', 'description' => 'IANA timezone identifier, e.g. Europe/Vienna. Empty if unknown; pass an empty string to clear when updating.' ), 'read' => true, 'create' => true, 'update' => true, 'sanitize' => 'sanitize_text_field' ),
		'birthday' => array( 'schema' => array( 'type' => 'string', 'description' => 'YYYY-MM-DD or MM-DD' ), 'read' => true, 'create' => true, 'update' => true, 'sanitize' => 'sanitize_text_field' ),
		'company_anniversary' => array( 'schema' => array( 'type' => 'string', 'description' => 'Company start date in YYYY-MM-DD format. Used for recurring company anniversaries. Pass an empty string to clear.', 'pattern' => '^(\d{4}-\d{2}-\d{2})?$' ), 'read' => true, 'create' => true, 'update' => true, 'sanitize' => 'sanitize_text_field' ),
		'github' => array( 'schema' => array( 'type' => 'string' ), 'read' => true, 'create' => true, 'update' => true, 'sanitize' => 'sanitize_text_field' ),
		'linkedin' => array( 'schema' => array( 'type' => 'string' ), 'read' => true, 'create' => true, 'update' => true, 'sanitize' => 'sanitize_text_field' ),
		'wordpress' => array( 'schema' => array( 'type' => 'string' ), 'read' => true, 'create' => true, 'update' => true, 'sanitize' => 'sanitize_text_field' ),
		'website' => array( 'schema' => array( 'type' => 'string' ), 'read' => true, 'create' => true, 'update' => true, 'sanitize' => 'sanitize_text_field' ),
		'deceased' => array( 'schema' => array( 'type' => 'boolean', 'description' => 'Set to true if the person has passed away' ), 'read' => true, 'create' => true, 'update' => true, 'sanitize' => 'boolval' ),
		'deceased_date' => array( 'schema' => array( 'type' => 'string', 'description' => 'Date of passing in YYYY-MM-DD format', 'pattern' => '^(\d{4}-\d{2}-\d{2})?$' ), 'read' => true, 'create' => true, 'update' => true, 'sanitize' => 'sanitize_text_field' ),
		'partner' => array( 'schema' => array( 'type' => 'string', 'description' => 'Partner or spouse name' ), 'read' => true, 'create' => true, 'update' => true, 'sanitize' => 'sanitize_text_field' ),
		'partner_birthday' => array( 'schema' => array( 'type' => 'string', 'description' => 'YYYY-MM-DD or MM-DD; empty to clear' ), 'read' => true, 'create' => true, 'update' => true, 'sanitize' => 'sanitize_text_field' ),
		'linear' => array( 'schema' => array( 'type' => 'string', 'description' => 'Linear ID' ), 'read' => true, 'create' => true, 'update' => true, 'sanitize' => 'sanitize_text_field' ),
		'new_company' => array( 'schema' => array( 'type' => 'string', 'description' => 'New company name for alumni' ), 'read' => true, 'create' => true, 'update' => true, 'sanitize' => 'sanitize_text_field' ),
		'new_company_website' => array( 'schema' => array( 'type' => 'string' ), 'read' => true, 'create' => true, 'update' => true, 'sanitize' => 'sanitize_text_field' ),
		'left_company' => array( 'schema' => array( 'type' => 'boolean', 'description' => 'Whether the person has left the company' ), 'read' => true, 'create' => true, 'update' => true, 'sanitize' => 'boolval' ),
	);
}

function ability_profile_schema( $operation ) {
	$properties = array();
	foreach ( ability_profile_fields() as $field => $definition ) {
		if ( $definition[ $operation ] ) {
			$properties[ $field ] = $definition['schema'];
			if ( $operation === 'read' ) {
				unset( $properties[ $field ]['pattern'], $properties[ $field ]['minLength'] );
			}
		}
	}
	return $properties;
}

function ability_profile_data( $person ) {
	$data = array();
	foreach ( ability_profile_fields() as $field => $definition ) {
		if ( $definition['read'] ) {
			$data[ $field ] = $definition['schema']['type'] === 'boolean'
				? (bool) ( $person->$field ?? false )
				: (string) ( $person->$field ?? '' );
		}
	}
	return $data;
}

function ability_profile_input( $input, $operation ) {
	$data = array();
	foreach ( ability_profile_fields() as $field => $definition ) {
		if ( $definition[ $operation ] && isset( $input[ $field ] ) ) {
			$data[ $field ] = call_user_func( $definition['sanitize'], $input[ $field ] );
		}
	}
	return $data;
}

function register_crm_abilities() {
	wp_register_ability( 'personal-crm/list-people', array(
		'label'       => __( 'List People', 'personal-crm' ),
		'description' => __( 'Returns all people in the CRM with their username, name, email, role, and group memberships.', 'personal-crm' ),
		'category'    => 'personal-crm',
		'output_schema' => array(
			'type'  => 'array',
			'items' => array(
				'type'       => 'object',
				'properties' => array(
					'username' => array( 'type' => 'string', 'description' => 'Unique identifier used in all other abilities' ),
					'name'     => array( 'type' => 'string', 'description' => 'Full display name' ),
					'email'    => array( 'type' => 'string' ),
					'role'     => array( 'type' => 'string' ),
					'groups'   => array( 'type' => 'array', 'items' => array( 'type' => 'string' ) ),
				),
			),
		),
		'execute_callback'    => __NAMESPACE__ . '\ability_list_people',
		'permission_callback' => __NAMESPACE__ . '\ability_permission_read',
		'meta' => array(
			'show_in_rest' => true,
			'annotations'  => array(
				'instructions' => 'Use when matching multiple names at once (e.g. bulk trip notes). For a single name lookup use search-people instead, which is faster. Match names from the source text against the "name" field. When a name is ambiguous and multiple people could match, call get-person on each candidate and compare their recent_notes and role to decide.',
				'readonly'     => true,
				'destructive'  => false,
			),
		),
	) );

	wp_register_ability( 'personal-crm/search-people', array(
		'label'       => __( 'Search People', 'personal-crm' ),
		'description' => __( 'Search for a person by name, first name, last name, or nickname. Returns ranked matches.', 'personal-crm' ),
		'category'    => 'personal-crm',
		'input_schema' => array(
			'type'       => 'object',
			'properties' => array(
				'queries' => array(
					'type'        => 'array',
					'description' => 'One or more name strings to search for. Each entry is searched independently.',
					'items'       => array( 'type' => 'string' ),
					'minItems'    => 1,
				),
				'name'    => array(
					'type'        => 'string',
					'description' => 'Shorthand for searching a single name. Equivalent to queries: [name].',
					'minLength'   => 1,
				),
			),
		),
		'output_schema' => array(
			'type'                 => 'object',
			'description'          => 'Map of query → array of matches. Each match includes username, name, email, role, and match_quality.',
			'additionalProperties' => array(
				'type'  => 'array',
				'items' => array(
					'type'       => 'object',
					'properties' => array(
						'username'      => array( 'type' => 'string' ),
						'name'          => array( 'type' => 'string' ),
						'email'         => array( 'type' => 'string' ),
						'role'          => array( 'type' => 'string' ),
						'match_quality' => array( 'type' => 'string', 'description' => 'exact, full, first, last, or nickname' ),
					),
				),
			),
		),
		'execute_callback'    => __NAMESPACE__ . '\ability_search_people',
		'permission_callback' => __NAMESPACE__ . '\ability_permission_read',
		'meta' => array(
			'show_in_rest' => true,
			'annotations'  => array(
				'instructions' => 'Pass all names at once to resolve a list of people in a single call. Use queries (array of strings) for multiple names, or name (single string) for one. Returns a map of query → matches. An empty array for a query means no match — collect all unmatched names and call add-people for them in one batch. If a query returns multiple matches, call get-person on each candidate to disambiguate. Only call add-people when a query returns no results.',
				'readonly'     => true,
				'destructive'  => false,
			),
		),
	) );

	wp_register_ability( 'personal-crm/get-person', array(
		'label'       => __( 'Get Person', 'personal-crm' ),
		'description' => __( 'Get full details for a specific person by their username, including profile fields, group memberships, recent notes, and personal events.', 'personal-crm' ),
		'category'    => 'personal-crm',
		'input_schema' => array(
			'type'       => 'object',
			'properties' => array(
				'username'    => array( 'type' => 'string', 'description' => 'The unique username of the person', 'minLength' => 1 ),
				'notes_limit' => array( 'type' => 'integer', 'description' => 'Number of notes to return (default 5, pass -1 for all)', 'default' => 5 ),
			),
			'required'             => array( 'username' ),
			'additionalProperties' => false,
		),
		'output_schema' => array(
			'type'       => 'object',
			'properties' => array_merge( ability_profile_schema( 'read' ), array(
				'username'        => array( 'type' => 'string' ),
				'url'             => array( 'type' => 'string', 'description' => 'Link to this person\'s profile in the CRM' ),
				'edit_url'        => array( 'type' => 'string', 'description' => 'Link to edit this person\'s profile' ),
				'groups'          => array( 'type' => 'array', 'items' => array( 'type' => 'string' ) ),
				'recent_notes'    => array(
					'type'        => 'array',
					'description' => 'Up to 5 most recent notes',
					'items'       => array(
						'type'       => 'object',
						'properties' => array(
							'id'   => array( 'type' => 'integer', 'description' => 'Use this in edit-note and delete-note' ),
							'text' => array( 'type' => 'string' ),
							'date' => array( 'type' => 'string' ),
						),
					),
				),
				'personal_events' => array( 'type' => 'array', 'items' => array( 'type' => 'object' ), 'description' => 'Past meetings and events' ),
			) ),
		),
		'execute_callback'    => __NAMESPACE__ . '\ability_get_person',
		'permission_callback' => __NAMESPACE__ . '\ability_permission_read',
		'meta' => array(
			'show_in_rest' => true,
			'annotations'  => array(
				'instructions' => 'Use to disambiguate between multiple search results: compare role and recent_notes to determine which person matches your source text. Use company_anniversary to check the stored company start date before updating it. Also use before adding notes or meetings to check whether the same information was already recorded. Always include the returned "url" as a markdown link when mentioning the person. Use "edit_url" if the user wants to make changes themselves.',
				'readonly'     => true,
				'destructive'  => false,
			),
		),
	) );

	wp_register_ability( 'personal-crm/list-groups', array(
		'label'       => __( 'List Groups', 'personal-crm' ),
		'description' => __( 'Returns all groups in the CRM with their slug, name, type ("team" for Work or "group" for Personal), and member count.', 'personal-crm' ),
		'category'    => 'personal-crm',
		'output_schema' => array(
			'type'  => 'array',
			'items' => array(
				'type'       => 'object',
				'properties' => array(
					'slug'         => array( 'type' => 'string', 'description' => 'Unique identifier for the group' ),
					'name'         => array( 'type' => 'string' ),
					'type'         => array( 'type' => 'string', 'enum' => array( 'team', 'group' ), 'description' => '"team" for Work or "group" for Personal' ),
					'icon'         => array( 'type' => 'string' ),
					'member_count' => array( 'type' => 'integer' ),
					'parent_slug'  => array( 'type' => 'string', 'description' => 'Slug of parent group, or empty if top-level' ),
				),
			),
		),
		'execute_callback'    => __NAMESPACE__ . '\ability_list_groups',
		'permission_callback' => __NAMESPACE__ . '\ability_permission_read',
		'meta' => array(
			'show_in_rest' => true,
			'annotations'  => array(
				'instructions' => 'Use when the source text mentions an event, conference, or organization (e.g. "WordCamp Vienna", "team offsite"). Find the matching group and mention its name in meeting notes for context. Groups are not directly attached to personal meetings — they provide context only.',
				'readonly'     => true,
				'destructive'  => false,
			),
		),
	) );

	wp_register_ability( 'personal-crm/create-group', array(
		'label'       => __( 'Create Group', 'personal-crm' ),
		'description' => __( 'Create a Personal group (default) or a Work team in the CRM. Returns the slug of the created group, which can be used to assign people to it.', 'personal-crm' ),
		'category'    => 'personal-crm',
		'input_schema' => array(
			'type'       => 'object',
			'properties' => array(
				'name' => array( 'type' => 'string', 'description' => 'Display name of the group', 'minLength' => 1 ),
				'type' => array(
					'type'        => 'string',
					'description' => 'Use "team" for Work or "group" for Personal (default). The legacy alias "social" is accepted for Personal.',
					'enum'        => array( 'team', 'group', 'social' ),
					'default'     => 'group',
				),
				'icon'      => array( 'type' => 'string', 'description' => 'Optional emoji icon, e.g. "🏠"' ),
				'parent_slug' => array( 'type' => 'string', 'description' => 'Slug of parent group to nest under (optional)' ),
			),
			'required'             => array( 'name' ),
			'additionalProperties' => false,
		),
		'output_schema' => array(
			'type'       => 'object',
			'properties' => array(
				'slug'    => array( 'type' => 'string', 'description' => 'Use this slug in assign-person-to-group' ),
				'created' => array( 'type' => 'boolean', 'description' => 'False if a group with this slug already existed' ),
			),
		),
		'execute_callback'    => __NAMESPACE__ . '\ability_create_group',
		'permission_callback' => __NAMESPACE__ . '\ability_permission_write',
		'meta' => array(
			'show_in_rest' => true,
			'annotations'  => array(
				'instructions' => 'Call list-groups first to check whether the group already exists. Only call this if no matching group is found. Use type "group" for family/friend/neighbourhood groups, "team" for work/project groups. The returned slug is what you pass to assign-person-to-group.',
				'readonly'     => false,
				'destructive'  => false,
				'idempotent'   => false,
			),
		),
	) );

	wp_register_ability( 'personal-crm/assign-person-to-group', array(
		'label'       => __( 'Assign Person to Group', 'personal-crm' ),
		'description' => __( 'Add an existing person to a group. Safe to call even if they are already a member.', 'personal-crm' ),
		'category'    => 'personal-crm',
		'input_schema' => array(
			'type'       => 'object',
			'properties' => array(
				'username'   => array( 'type' => 'string', 'description' => 'Username of the person', 'minLength' => 1 ),
				'group_slug' => array( 'type' => 'string', 'description' => 'Slug of the group (from list-groups or create-group)', 'minLength' => 1 ),
				'joined_date' => array( 'type' => 'string', 'description' => 'Optional join date in YYYY-MM-DD format', 'pattern' => '^(\d{4}-\d{2}-\d{2})?$' ),
			),
			'required'             => array( 'username', 'group_slug' ),
			'additionalProperties' => false,
		),
		'output_schema' => array(
			'type'       => 'object',
			'properties' => array(
				'success'       => array( 'type' => 'boolean' ),
				'already_member' => array( 'type' => 'boolean', 'description' => 'True if the person was already in the group' ),
			),
		),
		'execute_callback'    => __NAMESPACE__ . '\ability_assign_person_to_group',
		'permission_callback' => __NAMESPACE__ . '\ability_permission_write',
		'meta' => array(
			'show_in_rest' => true,
			'annotations'  => array(
				'instructions' => 'Use after create-group (or with a slug from list-groups) to add a person to a group. This is idempotent — calling it again for an existing member is safe and returns already_member: true. Use search-people or add-person first to obtain the username.',
				'readonly'     => false,
				'destructive'  => false,
				'idempotent'   => true,
			),
		),
	) );

	wp_register_ability( 'personal-crm/add-people', array(
		'label'       => __( 'Add People', 'personal-crm' ),
		'description' => __( 'Create one or more new people in the CRM in a single call. Usernames are auto-generated from names. Each person can optionally be assigned to groups immediately.', 'personal-crm' ),
		'category'    => 'personal-crm',
		'input_schema' => array(
			'type'       => 'object',
			'properties' => array(
				'people' => array(
					'type'     => 'array',
					'minItems' => 1,
					'items'    => array(
						'type'       => 'object',
						'properties' => array_merge( ability_profile_schema( 'create' ), array(
							'username' => array( 'type' => 'string', 'description' => 'Optional. Auto-generated from name if omitted.' ),
							'note'     => array( 'type' => 'string', 'description' => 'Initial note to attach' ),
							'groups'   => array(
								'type'        => 'array',
								'description' => 'Group slugs from list-groups or create-group. Membership start dates are left unknown.',
								'items'       => array( 'type' => 'string' ),
							),
						) ),
						'required'             => array( 'name' ),
						'additionalProperties' => false,
					),
				),
			),
			'required'             => array( 'people' ),
			'additionalProperties' => false,
		),
		'output_schema' => array(
			'type'  => 'array',
			'items' => array(
				'type'       => 'object',
				'properties' => array(
					'username' => array( 'type' => 'string', 'description' => 'Use this in subsequent add-note and add-meeting calls' ),
					'name'     => array( 'type' => 'string' ),
					'created'  => array( 'type' => 'boolean', 'description' => 'False means a person with this username already existed' ),
					'url'      => array( 'type' => 'string', 'description' => 'Link to this person\'s profile in the CRM' ),
				),
			),
		),
		'execute_callback'    => __NAMESPACE__ . '\ability_add_people',
		'permission_callback' => __NAMESPACE__ . '\ability_permission_write',
		'meta' => array(
			'show_in_rest' => true,
			'annotations'  => array(
				'instructions' => 'Only call this for names where search-people returned no results. Pass all new contacts at once. Include "groups" per entry to assign group membership immediately without a separate assign-person-to-group call. If created is false for an entry, that username already exists — use the returned username for subsequent calls.',
				'readonly'     => false,
				'destructive'  => false,
				'idempotent'   => false,
			),
		),
	) );

	wp_register_ability( 'personal-crm/update-person', array(
		'label'       => __( 'Update Person', 'personal-crm' ),
		'description' => __( 'Update fields on an existing person. Only the fields you provide are changed; all others are left as-is.', 'personal-crm' ),
		'category'    => 'personal-crm',
		'input_schema' => array(
			'type'       => 'object',
			'properties' => array_merge( ability_profile_schema( 'update' ), array(
				'username'        => array( 'type' => 'string', 'description' => 'Username of the person to update', 'minLength' => 1 ),
				'new_username'    => array( 'type' => 'string', 'description' => 'Rename the person to this new username. Must be unique.', 'minLength' => 1 ),
			) ),
			'required'             => array( 'username' ),
			'additionalProperties' => false,
		),
		'output_schema' => array(
			'type'       => 'object',
			'properties' => array(
				'success'  => array( 'type' => 'boolean' ),
				'username' => array( 'type' => 'string', 'description' => 'The (possibly updated) username' ),
				'url'      => array( 'type' => 'string', 'description' => 'Link to this person\'s profile in the CRM' ),
			),
		),
		'execute_callback'    => __NAMESPACE__ . '\ability_update_person',
		'permission_callback' => __NAMESPACE__ . '\ability_permission_write',
		'meta' => array(
			'show_in_rest' => true,
			'annotations'  => array(
				'instructions' => 'Use to change profile fields on an existing person — for example marking someone as deceased, correcting a name, adding a missing email, or renaming via new_username. Only supply the fields you want to change. Use company_anniversary for a company start date so the CRM can generate recurring anniversary events; do not save it only as a note. To add a note use add-note instead. Always include the returned "url" as a markdown link when mentioning the person.',
				'readonly'     => false,
				'destructive'  => false,
				'idempotent'   => true,
			),
		),
	) );

	wp_register_ability( 'personal-crm/add-note', array(
		'label'       => __( 'Add Note', 'personal-crm' ),
		'description' => __( 'Add a timestamped text note to an existing person. Call once per note — call multiple times to add multiple notes.', 'personal-crm' ),
		'category'    => 'personal-crm',
		'input_schema' => array(
			'type'       => 'object',
			'properties' => array(
				'username' => array( 'type' => 'string', 'description' => 'Username of the person', 'minLength' => 1 ),
				'note'     => array( 'type' => 'string', 'description' => 'The note text', 'minLength' => 1 ),
			),
			'required'             => array( 'username', 'note' ),
			'additionalProperties' => false,
		),
		'output_schema' => array(
			'type'       => 'object',
			'properties' => array(
				'success' => array( 'type' => 'boolean' ),
				'note_id' => array( 'type' => 'integer' ),
				'url'     => array( 'type' => 'string', 'description' => 'Link to this person\'s profile in the CRM' ),
			),
		),
		'execute_callback'    => __NAMESPACE__ . '\ability_add_note',
		'permission_callback' => __NAMESPACE__ . '\ability_permission_write',
		'meta' => array(
			'show_in_rest' => true,
			'annotations'  => array(
				'instructions' => 'Use for context, background, or observations about a person. Attach free-form text that should be visible on their profile. To add multiple notes, call this ability once per note.',
				'readonly'     => false,
				'destructive'  => false,
				'idempotent'   => false,
			),
		),
	) );

	wp_register_ability( 'personal-crm/edit-note', array(
		'label'       => __( 'Edit Note', 'personal-crm' ),
		'description' => __( 'Replace the text of an existing note. Use the note ID from get-person.', 'personal-crm' ),
		'category'    => 'personal-crm',
		'input_schema' => array(
			'type'       => 'object',
			'properties' => array(
				'note_id' => array( 'type' => 'integer', 'description' => 'The ID of the note to edit (from get-person recent_notes)' ),
				'note'    => array( 'type' => 'string', 'description' => 'The replacement text', 'minLength' => 1 ),
			),
			'required'             => array( 'note_id', 'note' ),
			'additionalProperties' => false,
		),
		'output_schema' => array(
			'type'       => 'object',
			'properties' => array(
				'success' => array( 'type' => 'boolean' ),
			),
		),
		'execute_callback'    => __NAMESPACE__ . '\ability_edit_note',
		'permission_callback' => __NAMESPACE__ . '\ability_permission_write',
		'meta' => array(
			'show_in_rest' => true,
			'annotations'  => array(
				'instructions' => 'Use to correct or update the text of an existing note. Call get-person first to obtain the note ID.',
				'readonly'     => false,
				'destructive'  => false,
				'idempotent'   => true,
			),
		),
	) );

	wp_register_ability( 'personal-crm/delete-note', array(
		'label'       => __( 'Delete Note', 'personal-crm' ),
		'description' => __( 'Permanently delete a note by its ID. Use the note ID from get-person.', 'personal-crm' ),
		'category'    => 'personal-crm',
		'input_schema' => array(
			'type'       => 'object',
			'properties' => array(
				'note_id' => array( 'type' => 'integer', 'description' => 'The ID of the note to delete (from get-person recent_notes)' ),
			),
			'required'             => array( 'note_id' ),
			'additionalProperties' => false,
		),
		'output_schema' => array(
			'type'       => 'object',
			'properties' => array(
				'success' => array( 'type' => 'boolean' ),
			),
		),
		'execute_callback'    => __NAMESPACE__ . '\ability_delete_note',
		'permission_callback' => __NAMESPACE__ . '\ability_permission_write',
		'meta' => array(
			'show_in_rest' => true,
			'annotations'  => array(
				'instructions' => 'Permanently removes a note. Call get-person first to obtain the note ID. This cannot be undone.',
				'readonly'     => false,
				'destructive'  => true,
				'idempotent'   => false,
			),
		),
	) );


}

function ability_permission_read() {
	return current_user_can( 'read' );
}

function ability_permission_write() {
	return current_user_can( 'edit_posts' );
}

function ability_list_people() {
	$crm    = PersonalCrm::get_instance();
	$people = $crm->storage->get_all_people();
	$result = array();

	foreach ( $people as $person ) {
		$groups = array();
		if ( ! empty( $person->groups ) ) {
			foreach ( $person->groups as $group ) {
				$groups[] = $group['group_name'];
			}
		}
		$result[] = array(
			'username' => $person->username,
			'name'     => $person->name,
			'email'    => $person->email ?? '',
			'role'     => $person->role ?? '',
			'groups'   => $groups,
		);
	}

	return $result;
}

function ability_search_people( $input ) {
	$queries = array();

	if ( ! empty( $input['queries'] ) ) {
		foreach ( $input['queries'] as $q ) {
			$queries[] = is_array( $q ) ? ( $q['name'] ?? '' ) : (string) $q;
		}
		$queries = array_values( array_filter( $queries ) );
	} else {
		foreach ( $input as $value ) {
			if ( is_string( $value ) && $value !== '' ) {
				$queries[] = $value;
			}
		}
	}

	if ( empty( $queries ) ) {
		return new \WP_Error( 'missing_input', __( 'Provide "queries" (array of name strings) or "name" (single name string).', 'personal-crm' ) );
	}

	$results = array();
	foreach ( $queries as $query ) {
		$results[ $query ] = search_people_by_query( $query );
	}
	return $results;
}

function search_people_by_query( $raw ) {
	global $wpdb;

	$words = preg_split( '/\s+/', trim( $raw ), -1, PREG_SPLIT_NO_EMPTY );
	$full  = '%' . $wpdb->esc_like( $raw ) . '%';
	$first = '%' . $wpdb->esc_like( $words[0] ) . '%';
	$last  = count( $words ) > 1 ? '%' . $wpdb->esc_like( end( $words ) ) . '%' : null;

	if ( $last ) {
		$sql = $wpdb->prepare(
			"SELECT username, name, email, role, nickname,
			        CASE
			            WHEN LOWER(name) = LOWER(%s)    THEN 'exact'
			            WHEN name LIKE %s               THEN 'full'
			            WHEN name LIKE %s               THEN 'first'
			            WHEN name LIKE %s               THEN 'last'
			            WHEN nickname LIKE %s           THEN 'nickname'
			            ELSE 'last'
			        END AS match_quality
			 FROM {$wpdb->prefix}personal_crm_people
			 WHERE name LIKE %s OR name LIKE %s OR name LIKE %s OR nickname LIKE %s",
			$raw, $full, $first, $last, $full,
			$full, $first, $last, $full
		);
	} else {
		$sql = $wpdb->prepare(
			"SELECT username, name, email, role, nickname,
			        CASE
			            WHEN LOWER(name) = LOWER(%s)        THEN 'exact'
			            WHEN name LIKE %s                   THEN 'full'
			            WHEN name LIKE %s                   THEN 'first'
			            WHEN nickname LIKE %s               THEN 'nickname'
			            ELSE 'last'
			        END AS match_quality
			 FROM {$wpdb->prefix}personal_crm_people
			 WHERE name LIKE %s OR name LIKE %s OR nickname LIKE %s",
			$raw, $full, $first, $full,
			$full, $first, $full
		);
	}

	$rows = $wpdb->get_results( $sql, ARRAY_A );
	if ( ! $rows ) {
		return array();
	}

	$order = array( 'exact' => 0, 'full' => 1, 'first' => 2, 'last' => 3, 'nickname' => 4 );
	usort( $rows, function( $a, $b ) use ( $order ) {
		$diff = ( $order[ $a['match_quality'] ] ?? 5 ) - ( $order[ $b['match_quality'] ] ?? 5 );
		return $diff !== 0 ? $diff : strcmp( $a['name'], $b['name'] );
	} );

	return array_map( function( $row ) {
		return array(
			'username'      => $row['username'],
			'name'          => $row['name'],
			'url'           => home_url( '/personal-crm/person/' . $row['username'] ),
			'email'         => $row['email'],
			'role'          => $row['role'],
			'match_quality' => $row['match_quality'],
		);
	}, $rows );
}

function ability_list_groups() {
	global $wpdb;

	$groups = $wpdb->get_results(
		"SELECT g.id, g.slug, g.group_name, g.type, g.display_icon, g.parent_id,
		        (SELECT COUNT(*) FROM {$wpdb->prefix}personal_crm_people_groups pg WHERE pg.group_id = g.id) AS member_count
		 FROM {$wpdb->prefix}personal_crm_groups g
		 ORDER BY COALESCE(g.parent_id, 0), g.sort_order, g.group_name",
		ARRAY_A
	);

	if ( ! $groups ) {
		return array();
	}

	$slug_by_id = array();
	foreach ( $groups as $g ) {
		$slug_by_id[ $g['id'] ] = $g['slug'];
	}

	return array_map( function( $g ) use ( $slug_by_id ) {
		return array(
			'slug'         => $g['slug'],
			'name'         => $g['group_name'],
			'type'         => Group::normalize_type( $g['type'] ?? 'team' ),
			'icon'         => $g['display_icon'] ?? '',
			'member_count' => (int) $g['member_count'],
			'parent_slug'  => $g['parent_id'] ? ( $slug_by_id[ $g['parent_id'] ] ?? '' ) : '',
		);
	}, $groups );
}

function ability_get_person( $input ) {
	$crm    = PersonalCrm::get_instance();
	$person = $crm->storage->get_person( $input['username'] );

	if ( ! $person ) {
		return new \WP_Error( 'person_not_found', sprintf( __( 'No person found with username "%s".', 'personal-crm' ), $input['username'] ) );
	}

	$groups = array();
	if ( ! empty( $person->groups ) ) {
		foreach ( $person->groups as $group ) {
			$groups[] = $group['group_name'];
		}
	}

	$recent_notes = array();
	if ( ! empty( $person->notes ) ) {
		$notes_limit = isset( $input['notes_limit'] ) ? (int) $input['notes_limit'] : 5;
		$notes_slice = $notes_limit === -1 ? $person->notes : array_slice( $person->notes, 0, $notes_limit );
		foreach ( $notes_slice as $note ) {
			$recent_notes[] = array(
				'id'   => (int) $note['id'],
				'text' => $note['text'],
				'date' => $note['date'],
			);
		}
	}

	return array_merge( ability_profile_data( $person ), array(
		'username'        => $person->username,
		'url'             => home_url( '/personal-crm/person/' . $person->username ),
		'edit_url'        => home_url( '/personal-crm/admin/person/' . $person->username ),
		'groups'          => $groups,
		'recent_notes'    => $recent_notes,
		'personal_events' => $person->personal_events ?? array(),
	) );
}

function ability_create_group( $input ) {
	$crm     = PersonalCrm::get_instance();
	$storage = $crm->storage;

	$name = sanitize_text_field( $input['name'] );
	$type = Group::normalize_type( $input['type'] ?? 'group' );
	$icon = sanitize_text_field( $input['icon'] ?? '' );

	// Build base slug from name.
	$base_slug = sanitize_title( $name );
	$base_slug = str_replace( '-', '_', $base_slug );

	// Handle optional parent.
	$parent_id = null;
	if ( ! empty( $input['parent_slug'] ) ) {
		$parent = $storage->get_group( sanitize_text_field( $input['parent_slug'] ) );
		if ( $parent ) {
			$parent_id = $parent->id;
			$base_slug = $parent->slug . '_' . $base_slug;
		}
	}

	// Check if it already exists.
	$existing = $storage->get_group( $base_slug );
	if ( $existing ) {
		return array( 'slug' => $base_slug, 'created' => false );
	}

	$config = array(
		'group_name'          => $name,
		'type'                => $type,
		'display_icon'        => $icon,
		'parent_id'           => $parent_id,
		'activity_url_prefix' => '',
		'sort_order'          => 0,
		'include_events_in_parent' => 1,
		'default'             => 0,
	);

	$slug = $storage->save_group( null, $config );

	if ( ! $slug ) {
		return new \WP_Error( 'save_failed', __( 'Failed to create group.', 'personal-crm' ) );
	}

	return array( 'slug' => $slug, 'created' => true );
}

function ability_assign_person_to_group( $input ) {
	$crm     = PersonalCrm::get_instance();
	$storage = $crm->storage;

	$username   = $input['username'];
	$group_slug = $input['group_slug'];

	$person_id = $storage->get_person_id( $username );
	if ( ! $person_id ) {
		return new \WP_Error( 'person_not_found', sprintf( __( 'No person found with username "%s".', 'personal-crm' ), $username ) );
	}

	$group = $storage->get_group( $group_slug );
	if ( ! $group ) {
		return new \WP_Error( 'group_not_found', sprintf( __( 'No group found with slug "%s".', 'personal-crm' ), $group_slug ) );
	}

	global $wpdb;
	$existing = $wpdb->get_var( $wpdb->prepare(
		"SELECT id FROM {$wpdb->prefix}personal_crm_people_groups WHERE person_id = %d AND group_id = %d",
		$person_id, $group->id
	) );

	if ( $existing ) {
		return array( 'success' => true, 'already_member' => true );
	}

	$joined_date = ! empty( $input['joined_date'] ) ? $input['joined_date'] : 'default';
	$result      = $storage->add_person_to_group( $person_id, $group->id, $joined_date );

	if ( $result === false ) {
		return new \WP_Error( 'save_failed', __( 'Failed to assign person to group.', 'personal-crm' ) );
	}

	return array( 'success' => true, 'already_member' => false );
}

function ability_add_people( $input ) {
	$crm     = PersonalCrm::get_instance();
	$storage = $crm->storage;
	$results = array();

	foreach ( $input['people'] as $entry ) {
		$name     = sanitize_text_field( $entry['name'] );
		$username = ! empty( $entry['username'] )
			? sanitize_text_field( $entry['username'] )
			: generate_crm_username( $name, $storage );

		if ( $storage->get_person( $username ) ) {
			$results[] = array( 'username' => $username, 'name' => $name, 'created' => false, 'url' => home_url( '/personal-crm/person/' . $username ) );
			continue;
		}

		$person_data = build_empty_person_data( $name, $entry );
		if ( $storage->save_person( $username, $person_data ) === false ) {
			$results[] = array( 'username' => $username, 'name' => $name, 'created' => false, 'url' => home_url( '/personal-crm/person/' . $username ) );
			continue;
		}

		$person_id = $storage->get_person_id( $username );

		if ( ! empty( $entry['note'] ) && $person_id ) {
			$storage->add_person_note( $person_id, sanitize_textarea_field( $entry['note'] ) );
		}

		if ( ! empty( $entry['groups'] ) && $person_id ) {
			foreach ( $entry['groups'] as $group_slug ) {
				$group = $storage->get_group( sanitize_text_field( $group_slug ) );
				if ( $group ) {
					$storage->add_person_to_group( $person_id, $group->id, null );
				}
			}
		}

		$results[] = array( 'username' => $username, 'name' => $name, 'created' => true, 'url' => home_url( '/personal-crm/person/' . $username ) );
	}

	return $results;
}

function ability_update_person( $input ) {
	global $wpdb;

	$crm       = PersonalCrm::get_instance();
	$username  = $input['username'];
	$person_id = $crm->storage->get_person_id( $username );

	if ( ! $person_id ) {
		return new \WP_Error( 'person_not_found', sprintf( __( 'No person found with username "%s".', 'personal-crm' ), $username ) );
	}

	$update_data   = array();
	$update_format = array();

	if ( ! empty( $input['new_username'] ) ) {
		$new_username = sanitize_text_field( $input['new_username'] );
		if ( $new_username !== $username && $crm->storage->get_person_id( $new_username ) ) {
			return new \WP_Error( 'username_taken', sprintf( __( 'Username "%s" is already in use.', 'personal-crm' ), $new_username ) );
		}
		$update_data['username'] = $new_username;
		$update_format[]         = '%s';
		$username                = $new_username;
	}

	foreach ( ability_profile_input( $input, 'update' ) as $field => $value ) {
		$is_boolean = ability_profile_fields()[ $field ]['schema']['type'] === 'boolean';
		$update_data[ $field ] = $is_boolean ? (int) $value : $value;
		$update_format[] = $is_boolean ? '%d' : '%s';
	}

	if ( ! empty( $update_data ) ) {
		$result = $wpdb->update(
			$wpdb->prefix . 'personal_crm_people',
			$update_data,
			array( 'id' => $person_id ),
			$update_format,
			array( '%d' )
		);

		if ( $result === false ) {
			return new \WP_Error( 'save_failed', $wpdb->last_error ?: __( 'Failed to update person.', 'personal-crm' ) );
		}
	}

	return array(
		'success'  => true,
		'username' => $username,
		'url'      => home_url( '/personal-crm/person/' . $username ),
	);
}

function ability_add_note( $input ) {
	$crm       = PersonalCrm::get_instance();
	$storage   = $crm->storage;
	$person_id = $storage->get_person_id( $input['username'] );

	if ( ! $person_id ) {
		return new \WP_Error( 'person_not_found', sprintf( __( 'No person found with username "%s".', 'personal-crm' ), $input['username'] ) );
	}

	$result = $storage->add_person_note( $person_id, sanitize_textarea_field( $input['note'] ) );

	if ( $result === false ) {
		return new \WP_Error( 'save_failed', __( 'Failed to save note.', 'personal-crm' ) );
	}

	global $wpdb;
	return array( 'success' => true, 'note_id' => $wpdb->insert_id, 'url' => home_url( '/personal-crm/person/' . $input['username'] ) );
}

function ability_edit_note( $input ) {
	$crm    = PersonalCrm::get_instance();
	$result = $crm->storage->update_person_note( (int) $input['note_id'], sanitize_textarea_field( $input['note'] ) );

	if ( $result === false ) {
		return new \WP_Error( 'save_failed', __( 'Failed to update note.', 'personal-crm' ) );
	}

	return array( 'success' => true );
}

function ability_delete_note( $input ) {
	$crm    = PersonalCrm::get_instance();
	$result = $crm->storage->delete_person_note( (int) $input['note_id'] );

	if ( $result === false ) {
		return new \WP_Error( 'delete_failed', __( 'Failed to delete note.', 'personal-crm' ) );
	}

	return array( 'success' => true );
}




/**
 * Convert a person object to the array format expected by save_person().
 */
function person_object_to_data( $person ) {
	return array(
		'name'                => $person->name,
		'nickname'            => $person->nickname ?? '',
		'role'                => $person->role ?? '',
		'email'               => $person->email ?? '',
		'birthday'            => $person->birthday ?? '',
		'company_anniversary' => $person->company_anniversary ?? '',
		'partner'             => $person->partner ?? '',
		'partner_birthday'    => $person->partner_birthday ?? '',
		'location'            => $person->location ?? '',
		'timezone'            => $person->timezone ?? '',
		'github'              => $person->github ?? '',
		'linear'              => $person->linear ?? '',
		'wordpress'           => $person->wordpress ?? '',
		'linkedin'            => $person->linkedin ?? '',
		'website'             => $person->website ?? '',
		'new_company'         => $person->new_company ?? '',
		'new_company_website' => $person->new_company_website ?? '',
		'deceased_date'       => $person->deceased_date ?? '',
		'left_company'        => $person->left_company ?? 0,
		'deceased'            => $person->deceased ?? 0,
		'kids'                => $person->kids ?? array(),
		'github_repos'        => $person->github_repos ?? array(),
		'personal_events'     => $person->personal_events ?? array(),
		'links'               => $person->links ?? array(),
	);
}

/**
 * Build a blank person data array for a new contact.
 */
function build_empty_person_data( $name, $input ) {
	$defaults = array();
	foreach ( ability_profile_fields() as $field => $definition ) {
		if ( $definition['create'] ) {
			$defaults[ $field ] = $definition['schema']['type'] === 'boolean' ? false : '';
		}
	}
	return array_merge( $defaults, array(
		'kids'            => array(),
		'github_repos'    => array(),
		'personal_events' => array(),
		'links'           => array(),
	), ability_profile_input( $input, 'create' ), array( 'name' => $name ) );
}

/**
 * Generate a unique username from a display name.
 */
function generate_crm_username( $name, $storage ) {
	$base = strtolower( $name );

	if ( class_exists( 'Transliterator' ) ) {
		$transliterator = \Transliterator::create( 'Any-Latin; Latin-ASCII' );
		if ( $transliterator ) {
			$base = $transliterator->transliterate( $base );
		}
	}

	$base = preg_replace( '/[^a-z0-9\s-]/', '', $base );
	$base = preg_replace( '/\s+/', '-', trim( $base ) );
	$base = preg_replace( '/-+/', '-', $base );

	$username = $base;
	$suffix   = 2;
	while ( $storage->get_person_id( $username ) ) {
		$username = $base . '-' . $suffix;
		$suffix++;
	}

	return $username;
}
