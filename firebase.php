    <?php
    require __DIR__ . '/vendor/autoload.php';
    use Kreait\Firebase\Factory;

    $factory = (new Factory)
        ->withServiceAccount(__DIR__ . '/carbone-beba8-firebase-adminsdk-fbsvc-29902a1320.json')
        ->withDatabaseUri('https://carbone-beba8-default-rtdb.firebaseio.com//');

    $database = $factory->createDatabase();