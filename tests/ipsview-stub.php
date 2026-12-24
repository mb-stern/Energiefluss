<?php

declare(strict_types=1);

class IPSModuleStrict
{
    public array $messages = [];
    public bool $sendSucceeds = true;
    public int $visualizationType = 0;
    private array $properties = [];
    private static array $attributes = [];

    public function __construct(public int $InstanceID) {}
    public function Create(): void {}
    public function ApplyChanges(): void {}
    public array $subscriptions = [];
    public array $references = [];
    public array $timers = [];
    public int $status = 0;
    protected function SetStatus(int $status): void { $this->status = $status; }
    protected function RegisterTimer(string $name, int $interval, string $script): void { $this->timers[$name] = $interval; }
    protected function SetTimerInterval(string $name, int $interval): void { $this->timers[$name] = $interval; }
    protected function RegisterMessage(int $id, int $message): void { $this->subscriptions[$id][] = $message; }
    protected function UnregisterMessage(int $id, int $message): void {
        $this->subscriptions[$id] = array_diff($this->subscriptions[$id], [$message]);
        if (!$this->subscriptions[$id]) unset($this->subscriptions[$id]);
    }
    protected function RegisterReference(int $id): void { $this->references[$id] = $id; }
    protected function UnregisterReference(int $id): void { unset($this->references[$id]); }
    protected function GetMessageList(): array { return $this->subscriptions; }
    protected function GetReferenceList(): array { return array_values($this->references); }
    protected function GetIDForIdent(string $ident): int { return 0; }
    public array $removedHooks = [];
    protected function UnregisterHook(string $hook): bool { $this->removedHooks[] = $hook; return true; }
    protected function SetVisualizationType(int $type): void { $this->visualizationType = $type; }
    protected function RegisterPropertyString(string $name, string $value): void { $this->properties[$name] = $value; }
    protected function RegisterPropertyInteger(string $name, int $value): void { $this->properties[$name] = $value; }
    protected function RegisterPropertyBoolean(string $name, bool $value): void { $this->properties[$name] = $value; }
    protected function ReadPropertyString(string $name): string { return $this->properties[$name]; }
    protected function ReadPropertyInteger(string $name): int { return $this->properties[$name]; }
    protected function ReadPropertyBoolean(string $name): bool { return $this->properties[$name]; }
    protected function RegisterAttributeString(string $name, string $value): void { self::$attributes[$this->InstanceID][$name] ??= $value; }
    protected function ReadAttributeString(string $name): string { return self::$attributes[$this->InstanceID][$name]; }
    protected function WriteAttributeString(string $name, string $value): void { self::$attributes[$this->InstanceID][$name] = $value; }
    protected function UpdateVisualizationValue(mixed $value): bool { $this->messages[] = $value; return $this->sendSucceeds; }
    protected function LogMessage(string $message, int $level): void { throw new RuntimeException($message); }
    public function setProperty(string $name, mixed $value): void { $this->properties[$name] = $value; }
}

$testVariables = [];
define('KR_READY', 10103);
define('VM_UPDATE', 10603);
define('IS_ACTIVE', 102);
define('IS_INACTIVE', 104);
define('KL_ERROR', 10200);
function IPS_GetKernelRunlevel(): int { return $GLOBALS['testRunlevel'] ?? 0; }
function IPS_VariableExists(int $id): bool { return array_key_exists($id, $GLOBALS['testVariables']); }
function IPS_ObjectExists(int $id): bool { return false; }
function GetValue(int $id): mixed { return $GLOBALS['testVariables'][$id]; }
function GetValueFormatted(int $id): string { return (string) GetValue($id); }

