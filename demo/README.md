# Replaying EonX EasyServerless with Symfony 8.1

[Commitkin](https://www.commitkin.com) runs downstream tests on a library PR so maintainers can see which changes break callers. [Demo PR](https://github.com/commitkin/demo-symfony/pull/1) · [Commitkin check](https://github.com/commitkin/demo-symfony/pull/1/checks?check_run_id=151335139079) · [Consumer run](https://github.com/commitkin/demo-easy-serverless/actions/runs/49193877210)

## Source mapping

[Symfony #63751](https://github.com/symfony/symfony/pull/63751) merged on 8.1 on May 5, 2026. Its single topic commit was 0e6a6ccbe5c0c3bda807914cc406e7a57581beae on cd39bc5f1e6990da2984cce36dee801ad9bf6e6d. We compared the actual merge with its first parent.

| Side | symfony/symfony | commitkin/demo-symfony |
| --- | --- | --- |
| Parent | 6bfcd4dba685087ca0f89b1930f0bef23a293ed3 | bd066ec63e8ac0b7ebdfc6b48348a5f40b558f20 |
| Merge | c0da75466791d02b9067524a0296022bbf0fc087 | 4ff735d2cce6d82dd99ebee260dfc9f69e47f2d9 |

From each GitHub source archive we took src/Symfony/Component/DependencyInjection at the package root and copied Bundle/FrameworkBundle, Component/HttpKernel and Component/Messenger from src/Symfony to replay/ by basename. These are distribution exports, which omit upstream tests. There are 18 changed files in the four exports. The service definition moved from FrameworkBundle to DependencyInjection and the old HttpKernel implementation became a deprecated subclass. Testing one component alone would mix revisions.

FrameworkBundle rejects applications requiring symfony/symfony. We kept the standalone symfony/dependency-injection composer.json and installed that package from a single ZIP. The observer in this directory maps the three companion namespaces to the installed ZIP with Composer's autoloader, checks for accidental loads from the standalone registry copies and records included file paths and SHA-256 hashes at shutdown. The workflow fixes file timestamps for repeatable ZIPs.

## Downstream test

The tested consumer is 687d5dc173270743081430ffef879cb38a973bc4. It uses src, bundle, license and the base test class from [EasyServerless on 7.x](https://github.com/eonx-com/easy-monorepo/tree/cd9b5a185c82d8d2d2c5444bb44ca384d8932923/packages/EasyServerless). [EonX #1890](https://github.com/eonx-com/easy-monorepo/pull/1890) merged on October 30, 2026. We copied the three test-side files from 8d8c2fb85dd39ecbc5a9faf345907876fb4d776b unchanged, including the FrameworkKernelStub update, framework_test.php and ResetServicesListenerTest.php. The test boots real bundles, gets the listener from the compiled container, calls it and checks its type. It does not verify the state of individual services or run a Lambda.

We focused the package manifest on this test, omitting Laravel dependencies, selecting the four affected components on 8.1 and adding the PSR HTTP message bridge. We generated a lock for this replay and changed the PHPUnit bootstrap to load the observer. The two builds use Composer's v8.1.14 lock label. Both kernels identify as 8.1.0-DEV. Neither is the published v8.1.14 build.

## Reproduction

Run the [reviewed workflow](../.github/workflows/commitkin-compatibility.yml) using the consumer at the tested SHA and the producer revisions above. The generated runner checks the installed package against every ZIP entry and hashes the remaining 80 installed packages. The underlying command is `vendor/bin/phpunit tests/Unit/src/Messenger/Listener/ResetServicesListenerTest.php`.

[Comparison output](evidence/commitkin.log) contains the three attempts from GitHub Actions with runner prefixes, terminal coloring and unrelated setup output removed. [Separate control](evidence/candidate-with-fix.log) uses the Commitkin Composer adapter in a fresh offline Linux amd64 container locally. Apply only `git apply -p3 demo/fix.patch` to the tested source, using the patch on this evidence branch, and repeat the command with the same candidate ZIP. The patch contains only EonX's listener fix. Compare the ZIP and dependency digests across the logs.
