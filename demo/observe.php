<?php
use Composer\InstalledVersions;

$loader = require __DIR__.'/../vendor/autoload.php';
$root = realpath(InstalledVersions::getInstallPath('symfony/dependency-injection'));
foreach (['Bundle\\FrameworkBundle', 'Component\\HttpKernel', 'Component\\Messenger'] as $namespace) {
    $component = substr($namespace, strrpos($namespace, '\\') + 1);
    $loader->setPsr4("Symfony\\$namespace\\", "$root/replay/$component");
}

register_shutdown_function(static function () {
    fprintf(STDERR, "PHP %s on %s %s\n", PHP_VERSION, PHP_OS, php_uname('m'));
    foreach (['symfony/dependency-injection', 'bref/symfony-messenger', 'phpunit/phpunit'] as $package) {
        fprintf(STDERR, "%s label=%s reference=%s path=%s\n", $package, InstalledVersions::getPrettyVersion($package), InstalledVersions::getReference($package), realpath(InstalledVersions::getInstallPath($package)));
    }
    fprintf(STDERR, "Symfony kernel %s\n", Symfony\Component\HttpKernel\Kernel::VERSION);
    foreach (get_included_files() as $file) {
        if (preg_match('~/vendor/symfony/(framework-bundle|http-kernel|messenger)/~', $file)) {
            throw new RuntimeException("Unexpected split package loaded from $file");
        }
        if (str_contains($file, '/vendor/symfony/dependency-injection/') && str_ends_with($file, '/Resources/config/services.php')) {
            fprintf(STDERR, "loaded %s sha256=%s\n", $file, hash_file('sha256', $file));
        }
        if (in_array(basename($file), ['FrameworkBundle.php', 'BrefMessengerBundle.php', 'EasyServerlessBundle.php', 'ResetServicesListener.php', 'ServicesResetter.php', 'ResetServicesListenerTest.php', 'FrameworkKernelStub.php', 'framework_test.php', 'ContainerBuilder.php', 'Kernel.php', 'Envelope.php', 'MessageBus.php', 'MessageBusInterface.php', 'SerializerInterface.php'], true)) {
            fprintf(STDERR, "loaded %s sha256=%s\n", $file, hash_file('sha256', $file));
        }
    }
});
