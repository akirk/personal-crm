<?php

use PersonalCRM\PersonalCrm;
use PersonalCRM\Storage;
use PHPUnit\Framework\TestCase;

require_once __DIR__ . '/../includes/personal-crm.php';
require_once __DIR__ . '/../includes/abilities.php';

class GroupMembershipTest extends TestCase {
	private $crm;
	private $previous_db;

	protected function setUp(): void {
		$this->previous_db = $GLOBALS['wpdb'] ?? null;
		$this->crm = ( new ReflectionClass( PersonalCrm::class ) )->newInstanceWithoutConstructor();
		$this->crm->storage = $this->createMock( Storage::class );
		PersonalCrm::set_instance( $this->crm );
	}

	protected function tearDown(): void {
		PersonalCrm::set_instance( null );
		$GLOBALS['wpdb'] = $this->previous_db;
		unset( $GLOBALS['test_abilities'] );
	}

	public function test_group_ability_schemas() {
		\PersonalCRM\register_crm_abilities();
		$abilities = $GLOBALS['test_abilities'];
		$type = $abilities['personal-crm/create-group']['input_schema']['properties']['type'];
		$this->assertSame( 'group', $type['default'] );
		$this->assertEqualsCanonicalizing( array( 'team', 'group', 'social' ), $type['enum'] );
		$output = $abilities['personal-crm/list-groups']['output_schema']['items']['properties']['type'];
		$this->assertEqualsCanonicalizing( array( 'team', 'group' ), $output['enum'] );
	}

	public function test_create_group_saves_canonical_types() {
		$saved = array();
		$this->crm->storage->method( 'save_group' )->willReturnCallback(
			function ( $id, $config ) use ( &$saved ) {
				$saved[] = $config['type'];
				return 'friends';
			}
		);
		foreach ( array( null, 'social', 'group', 'team' ) as $type ) {
			\PersonalCRM\ability_create_group( array_filter( array( 'name' => 'Friends', 'type' => $type ) ) );
		}
		$this->assertSame( array( 'group', 'group', 'group', 'team' ), $saved );
	}

	public function test_list_groups_normalizes_legacy_rows_even_before_migration() {
		$GLOBALS['wpdb'] = new class {
			public $prefix = 'wp_';
			public function get_results() {
				return array(
					array( 'id' => 1, 'slug' => 'office', 'group_name' => 'Office', 'type' => 'team', 'parent_id' => null, 'member_count' => 1 ),
					array( 'id' => 2, 'slug' => 'club', 'group_name' => 'Club', 'type' => 'social', 'parent_id' => 1, 'member_count' => 2 ),
					array( 'id' => 3, 'slug' => 'family', 'group_name' => 'Family', 'type' => 'group', 'parent_id' => null, 'member_count' => 3 ),
				);
			}
		};
		$groups = \PersonalCRM\ability_list_groups();
		$this->assertSame( array( 'team', 'group', 'group' ), array_column( $groups, 'type' ) );
		$this->assertSame( 'office', $groups[1]['parent_slug'] );
	}

	public function test_migration_only_updates_legacy_group_types() {
		$db = new class {
			public $prefix = 'wp_2_';
			public $updates = array();
			public function update( $table, $values, $where ) {
				$this->updates[] = array( $table, $values, $where );
				return 1;
			}
		};
		$storage = new Storage( $db );
		$this->assertSame( 1, $storage->migrate_social_groups() );
		$this->assertSame( array(
			array( 'wp_2_personal_crm_groups', array( 'type' => 'group' ), array( 'type' => 'social' ) ),
		), $db->updates );
	}

	public function test_bulk_add_leaves_membership_dates_unknown() {
		$storage = $this->crm->storage;
		$storage->method( 'save_person' )->willReturn( true );
		$storage->method( 'get_person_id' )->willReturn( 7 );
		$storage->method( 'get_group' )->willReturn( (object) array( 'id' => 1 ), (object) array( 'id' => 2 ) );
		$storage->expects( $this->exactly( 2 ) )->method( 'add_person_to_group' )->with( 7, $this->anything(), $this->isNull() );
		\PersonalCRM\ability_add_people( array( 'people' => array(
			array( 'name' => 'Jane', 'username' => 'jane', 'groups' => array( 'office', 'club' ) ),
		) ) );
	}

	public function test_history_skips_unknown_joins_and_keeps_known_departures() {
		$db = new class {
			public $prefix = 'wp_';
			public function prepare( $query, ...$args ) {
				return $query;
			}
			public function get_results( $query ) {
				if ( false === strpos( $query, 'people_groups_history' ) ) {
					return array( array( 'date' => null ) );
				}
				return array( array(
					'username' => 'jane', 'name' => 'Jane', 'nickname' => '',
					'new_company' => '', 'new_company_website' => '',
					'group_name' => 'Office', 'group_id' => 1,
					'date' => null, 'left_date' => '2025-01-01',
				) );
			}
		};
		$events = ( new Storage( $db ) )->get_group_membership_history( 1, false );
		$this->assertCount( 1, $events );
		$this->assertSame( 'leave', $events[0]['event_type'] );
		$this->assertSame( '2025-01-01', $events[0]['date'] );
	}

	public function test_group_and_profile_tenure_uses_each_memberships_own_type() {
		$work = array( 'id' => 1, 'slug' => 'office', 'type' => 'team', 'group_joined_date' => '2020-01-01' );
		$personal = array( 'id' => 2, 'slug' => 'club', 'type' => 'group', 'parent_id' => 1, 'group_joined_date' => '2021-01-01' );
		$member = (object) array( 'groups' => array( $work, $personal ) );
		$expected = $this->crm->format_tenure( $work['group_joined_date'] );
		$this->assertNotEmpty( $expected );
		$this->assertSame( $expected, $this->crm->get_member_tenure( $member, 1 ) );
		$this->assertSame( '', $this->crm->get_member_tenure( $member, 2 ) );
		$this->assertSame( '', $this->crm->get_membership_tenure( $personal ) );
		$this->assertSame( '2021-01-01', $member->groups[1]['group_joined_date'] );
		$personal['type'] = 'social';
		$this->assertSame( '', $this->crm->get_membership_tenure( $personal ) );
		$work['group_joined_date'] = null;
		$this->assertSame( '', $this->crm->get_membership_tenure( $work ) );
	}
}
