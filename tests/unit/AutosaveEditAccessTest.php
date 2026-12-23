<?php

use PHPUnit\Framework\TestCase;

if ( !class_exists( 'ezjscServerFunctions' ) )
{
    /** The base class of ezjscore, which these tests run without */
    class ezjscServerFunctions
    {
    }
}
require_once dirname( __DIR__, 2 ) . '/classes/ezjscserverfunctionsautosave.php';

/** Exposes the check saveDraft() asks before it stores anything */
class AutosaveEditAccessTestFunctions extends ezjscServerFunctionsAutosave
{
    public static function check( $user, $object, $version )
    {
        return self::mayStore( $user, $object, $version );
    }
}

/** A user, an object and a version as the check reads them */
class AutosaveEditAccessTestUser
{
    public $registered;
    public $id;

    public function __construct( $registered, $id )
    {
        $this->registered = $registered;
        $this->id = $id;
    }

    public function isRegistered()
    {
        return $this->registered;
    }

    public function attribute( $name )
    {
        return $name === 'contentobject_id' ? $this->id : null;
    }
}

class AutosaveEditAccessTestVersion
{
    public $creator;

    public function __construct( $creator )
    {
        $this->creator = $creator;
    }

    public function attribute( $name )
    {
        return $name === 'creator_id' ? $this->creator : null;
    }
}

class AutosaveEditAccessTestObject
{
    public $asked = array();
    public $editable;

    public function __construct( $editable )
    {
        $this->editable = $editable;
    }

    public function editAccess( $version = null )
    {
        $this->asked[] = $version;
        return $this->editable;
    }
}

/**
 * ezautosave::saveDraft stores input only for a registered user, into its own draft, of an object it may edit; the
 * server function needs the policy ezjscore/call with the function list ezautosave.
 */
class AutosaveEditAccessTest extends TestCase
{
    public function testOwnDraftOfAnEditableObject(): void
    {
        $object = new AutosaveEditAccessTestObject( true );
        $version = new AutosaveEditAccessTestVersion( 14 );
        $this->assertTrue( AutosaveEditAccessTestFunctions::check( new AutosaveEditAccessTestUser( true, 14 ), $object, $version ) );
        $this->assertSame( array( $version ), $object->asked, 'asked like content/edit, with the draft' );
    }

    public function testAnonymousNeverStores(): void
    {
        // every anonymous visitor is the same user (10): the creator id matches, the user is still refused
        $this->assertFalse( AutosaveEditAccessTestFunctions::check( new AutosaveEditAccessTestUser( false, 10 ),
                                                                    new AutosaveEditAccessTestObject( true ), new AutosaveEditAccessTestVersion( 10 ) ) );
        $this->assertFalse( AutosaveEditAccessTestFunctions::check( null, new AutosaveEditAccessTestObject( true ), new AutosaveEditAccessTestVersion( 10 ) ) );
    }

    public function testAnotherUsersDraftOrAnObjectTheUserMayNotEdit(): void
    {
        $this->assertFalse( AutosaveEditAccessTestFunctions::check( new AutosaveEditAccessTestUser( true, 14 ),
                                                                    new AutosaveEditAccessTestObject( true ), new AutosaveEditAccessTestVersion( 15 ) ) );
        $this->assertFalse( AutosaveEditAccessTestFunctions::check( new AutosaveEditAccessTestUser( true, 14 ),
                                                                    new AutosaveEditAccessTestObject( false ), new AutosaveEditAccessTestVersion( 14 ) ) );
    }

    public function testTheCheckIsNotAServerFunction(): void
    {
        $method = new ReflectionMethod( 'ezjscServerFunctionsAutosave', 'mayStore' );
        $this->assertFalse( $method->isPublic(), 'ezjscore/call runs public static methods only' );
        $code = (string)file_get_contents( dirname( __DIR__, 2 ) . '/classes/ezjscserverfunctionsautosave.php' );
        $this->assertStringContainsString( '!eZUser::currentUser()->isRegistered()', $code );
        $this->assertStringContainsString( 'self::mayStore( eZUser::currentUser(), $contentObject, $version )', $code );
        // both checks come before anything is stored
        $this->assertLessThan( strpos( $code, '$version->store()' ), strpos( $code, 'self::mayStore(' ) );
    }

    public function testTheServerFunctionNeedsThePolicy(): void
    {
        $ini = (string)file_get_contents( dirname( __DIR__, 2 ) . '/settings/ezjscore.ini.append.php' );
        $this->assertMatchesRegularExpression( '/^\[ezjscServer\]\s*\n(?:#[^\n]*\n)*FunctionList\[\]=ezautosave$/m', $ini );
        $this->assertMatchesRegularExpression( '/^\[ezjscServer_ezautosave\][\s\S]*^Functions\[\]=ezautosave$[\s\S]*^RequirePolicy=enabled$/m', $ini );
    }
}
