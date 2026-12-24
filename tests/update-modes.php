<?php

declare(strict_types=1);

require __DIR__ . '/ipsview-stub.php';
require dirname(__DIR__) . '/Energie/module.php';

function verify(bool $ok, string $reason): void
{
    if (!$ok) {
        throw new RuntimeException($reason);
    }
}

$testRunlevel = KR_READY;
$testVariables = [201 => 120];
$module = new Energiefluss(12001);
$module->Create();
$module->setProperty('L1', 201);
$module->ApplyChanges();
verify($module->status === IS_ACTIVE && $module->subscriptions === [201 => [VM_UPDATE]], 'Default subscription');
verify($module->timers['PushState'] === 0, 'No polling by default');
$module->messages = [];
$module->MessageSink(0, 201, VM_UPDATE, [120, false, 120]);
verify(!$module->messages, 'Ignore unchanged values');
$testVariables[201] = 0;
$module->MessageSink(0, 201, VM_UPDATE, [0, true, 120]);
verify(count($module->messages) === 1, 'Keep transitions to zero');

$module->setProperty('UpdateInterval', 2);
$module->ApplyChanges();
verify(!$module->subscriptions && $module->timers['PushState'] === 2000, 'Poll without subscriptions');
verify(isset($module->references[201]), 'Keep input reference');
$module->messages = [];
for ($i = 1; $i <= 33; $i++) {
    $testVariables[201] = $i;
    $module->MessageSink(0, 201, VM_UPDATE, [$i, true, $i - 1]);
}
verify(!$module->messages, 'Ignore queued updates in timer mode');
$module->RequestAction('PushState', 0);
verify(count($module->messages) === 1, 'One push per tick');
verify(abs(json_decode($module->messages[0], true)['grid']) === 33, 'Use latest input');

$module->setProperty('InstanceEnabled', false);
$module->ApplyChanges();
verify($module->status === IS_INACTIVE && !$module->subscriptions && !$module->timers['PushState'], 'Pause all updates');
verify(isset($module->references[201]), 'Keep references while paused');
verify(json_decode(end($module->messages), true)['command'] === 'pause', 'Stop open tiles');
$module->messages = [];
$testVariables[201] = 45;
$module->MessageSink(0, 201, VM_UPDATE, [45, true, 33]);
$module->RequestAction('PushState', 0);
verify(!$module->messages, 'Ignore queued callbacks while paused');
verify(str_contains($module->GetVisualizationTile(), 'let paused = true;'), 'Open paused tile');

$module->setProperty('InstanceEnabled', true);
$module->ApplyChanges();
verify($module->timers['PushState'] === 2000 && isset(json_decode($module->messages[0], true)['stateVersion']), 'Resume immediately');
verify(abs(json_decode($module->messages[0], true)['grid']) === 45, 'Read latest value after pause');
$module->setProperty('UpdateInterval', 0);
$module->ApplyChanges();
$module->messages = [];
$module->RequestAction('PushState', 0);
verify(!$module->messages && $module->subscriptions === [201 => [VM_UPDATE]], 'Return to event mode');
echo "PASS: default, change filter, interval, pause and resume\n";

$groups = [];
for ($id = 202; $id <= 249; $id++) {
    $testVariables[$id] = 1;
    $groups[] = ['Name' => "Load $id", 'VariableID' => $id];
}
$module->setProperty('Groups', json_encode($groups, JSON_THROW_ON_ERROR));
$module->ApplyChanges();
verify(count($module->subscriptions) === 49, 'Subscribe to all 49 inputs');
foreach ([1, 60, 61] as $seconds) {
    $module->setProperty('UpdateInterval', $seconds);
    $module->ApplyChanges();
    verify(!$module->subscriptions && count($module->references) === 49, 'Keep 49 references without events');
    verify($module->timers['PushState'] === min(60, $seconds) * 1000, 'Timer boundaries');
}
echo "PASS: 49 inputs and timer boundaries\n";
