<?php

namespace Botble\Base\Supports;

class Filter extends ActionHookEvent
{
    public function fire(string $action, array $args)
    {
        $value = $args[0] ?? ''; // get the value, the first argument is always the value

        // Only this filter's listeners: walking (and sorting) every registered hook on each call was slow.
        $listeners = $this->getListeners()[$action] ?? null;

        if (! $listeners) {
            return $value;
        }

        ksort($listeners); // lowest priority number runs first

        foreach ($listeners as $arguments) {
            $parameters = [$value];
            for ($index = 1; $index < $arguments['arguments']; $index++) {
                if (isset($args[$index])) {
                    $parameters[] = $args[$index]; // add arguments if it is there
                }
            }

            $value = call_user_func_array($this->getFunction($arguments['callback']), $parameters);
        }

        return $value;
    }
}
