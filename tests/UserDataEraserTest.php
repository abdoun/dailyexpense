<?php

namespace Tests\Feature;

use App\Services\UserDataEraser;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Schema;
use PDO;
use Throwable;
use Tests\TestCase;

class UserDataEraserTest extends TestCase
{
    private string $tmp;

    private string $sessionPath;

    private string $logPath;

    private ?string $testDatabase = null;

    private array $serverConnection = [];

    protected function setUp(): void
    {
        parent::setUp();

        $this->tmp = sys_get_temp_dir().'/dailyexpense-eraser-'.uniqid();
        $this->sessionPath = $this->tmp.'/sessions';
        $this->logPath = $this->tmp.'/logs';
        File::makeDirectory($this->sessionPath, 0777, true);
        File::makeDirectory($this->logPath, 0777, true);

        $this->createTestDatabase();

        Schema::create('users', function (Blueprint $table) {
            $table->increments('id');
            $table->string('email');
            $table->string('username');
            $table->string('password');
            $table->tinyInteger('active')->default(1);
            $table->text('notes')->nullable();
        });

        Schema::create('expenditure', function (Blueprint $table) {
            $table->increments('id');
            $table->integer('user_id');
            $table->integer('category');
            $table->date('date_time');
            $table->integer('qty');
        });

        Schema::create('expenditure_category', function (Blueprint $table) {
            $table->increments('id');
            $table->integer('user_id');
            $table->string('name');
        });

        Schema::create('expenditure_type', function (Blueprint $table) {
            $table->increments('id');
            $table->integer('user_id');
            $table->string('name');
        });

        Schema::create('password_resets', function (Blueprint $table) {
            $table->string('email');
            $table->string('token');
        });
    }

    protected function tearDown(): void
    {
        File::deleteDirectory($this->tmp);
        $this->dropTestDatabase();
        parent::tearDown();
    }

    public function test_it_erases_the_account_and_related_data(): void
    {
        DB::table('users')->insert([
            ['id' => 1, 'email' => 'alice@example.com', 'username' => 'alice', 'password' => 'hash', 'active' => 1],
            ['id' => 2, 'email' => 'bob@example.com', 'username' => 'bob', 'password' => 'hash', 'active' => 1],
        ]);
        DB::table('expenditure')->insert([
            ['user_id' => 1, 'category' => 1, 'date_time' => '2026-12-20', 'qty' => 10],
            ['user_id' => 2, 'category' => 1, 'date_time' => '2026-12-20', 'qty' => 20],
        ]);
        DB::table('expenditure_category')->insert([
            ['user_id' => 1, 'name' => 'alice category'],
            ['user_id' => 2, 'name' => 'bob category'],
        ]);
        DB::table('expenditure_type')->insert([
            ['user_id' => 1, 'name' => 'alice type'],
            ['user_id' => 2, 'name' => 'bob type'],
        ]);
        DB::table('password_resets')->insert([
            ['email' => 'alice@example.com', 'token' => 'alice-token'],
            ['email' => 'bob@example.com', 'token' => 'bob-token'],
        ]);

        file_put_contents($this->sessionPath.'/alice', 'a:1:{s:8:"username";s:5:"alice";}');
        file_put_contents($this->sessionPath.'/bob', 'a:1:{s:8:"username";s:3:"bob";}');
        file_put_contents($this->sessionPath.'/anonymous', 'a:1:{s:6:"_token";s:4:"test";}');
        file_put_contents(
            $this->logPath.'/laravel.log',
            "Login for alice@example.com (alice) failed\nLogin for bob@example.com (bob) failed\nmalice is not alice\n"
        );

        $user = DB::table('users')->where('id', 1)->first();
        (new UserDataEraser($this->sessionPath, $this->logPath))->erase($user);

        $this->assertNull(DB::table('users')->where('id', 1)->first());
        $this->assertNotNull(DB::table('users')->where('id', 2)->first());

        $this->assertSame(0, DB::table('expenditure')->where('user_id', 1)->count());
        $this->assertSame(1, DB::table('expenditure')->where('user_id', 2)->count());
        $this->assertSame(0, DB::table('expenditure_category')->where('user_id', 1)->count());
        $this->assertSame(1, DB::table('expenditure_category')->where('user_id', 2)->count());
        $this->assertSame(0, DB::table('expenditure_type')->where('user_id', 1)->count());
        $this->assertSame(1, DB::table('expenditure_type')->where('user_id', 2)->count());

        $this->assertSame(0, DB::table('password_resets')->where('email', 'alice@example.com')->count());
        $this->assertSame(1, DB::table('password_resets')->where('email', 'bob@example.com')->count());

        $this->assertFileDoesNotExist($this->sessionPath.'/alice');
        $this->assertFileExists($this->sessionPath.'/bob');
        $this->assertFileExists($this->sessionPath.'/anonymous');

        $log = file_get_contents($this->logPath.'/laravel.log');
        $this->assertStringNotContainsString('alice@example.com', $log);
        $this->assertStringNotContainsString(' alice ', $log);
        $this->assertStringContainsString('bob@example.com', $log);
        $this->assertStringContainsString('malice', $log);
    }

    public function test_the_delete_account_page_and_submission_work(): void
    {
        DB::table('users')->insert([
            'email' => 'alice@example.com',
            'username' => 'alice',
            'password' => Hash::make('secret'),
            'active' => 1,
        ]);

        $this->withSession(['username' => 'alice'])
            ->get('/membership/delete')
            ->assertOk()
            ->assertSee('Permanently delete my account');

        $this->withSession(['username' => 'alice'])
            ->post('/membership/delete', ['password' => 'secret', 'confirm' => 1])
            ->assertOk()
            ->assertSee('Your account and associated data have been deleted.');

        $this->assertNull(DB::table('users')->where('username', 'alice')->first());
    }

    private function createTestDatabase(): void
    {
        $connection = config('database.connections.mysql');
        $this->serverConnection = $connection;
        $this->testDatabase = 'dailyexpense_test_'.substr(md5(uniqid('', true)), 0, 12);

        try {
            $pdo = $this->serverPdo($connection);
            $pdo->exec('CREATE DATABASE `'.$this->testDatabase.'` CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci');
        } catch (Throwable $e) {
            $this->testDatabase = null;
            $this->markTestSkipped('MySQL test database is not available: '.$e->getMessage());
        }

        config([
            'database.default' => 'mysql',
            'database.connections.mysql.database' => $this->testDatabase,
        ]);
        DB::purge('mysql');
    }

    private function dropTestDatabase(): void
    {
        if ($this->testDatabase === null) {
            return;
        }

        DB::disconnect('mysql');
        DB::purge('mysql');

        try {
            $this->serverPdo($this->serverConnection)
                ->exec('DROP DATABASE IF EXISTS `'.$this->testDatabase.'`');
        } catch (Throwable $e) {
            // The database is a disposable test database; do not fail the suite.
        }

        $this->testDatabase = null;
    }

    private function serverPdo(array $connection): PDO
    {
        $dsn = 'mysql:host='.($connection['host'] ?? '127.0.0.1');
        if (! empty($connection['port'])) {
            $dsn .= ';port='.$connection['port'];
        }

        return new PDO(
            $dsn,
            $connection['username'] ?? 'root',
            $connection['password'] ?? '',
            [PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION]
        );
    }
}
