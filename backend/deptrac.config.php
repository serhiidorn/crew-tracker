<?php

declare(strict_types=1);

use Deptrac\Deptrac\Contract\Config\Collector\ClassLikeConfig;
use Deptrac\Deptrac\Contract\Config\DeptracConfig;
use Deptrac\Deptrac\Contract\Config\Layer;
use Deptrac\Deptrac\Contract\Config\Ruleset;

/*
 * Layer boundaries. Inside a module dependencies only point inwards:
 * Presentation and Infrastructure -> Application -> Domain.
 * Other modules are visible only through their Contract.
 * Patterns use a single backslash: Deptrac escapes it itself.
 */
return static function (DeptracConfig $config): void {
    $modules = ['Identity', 'Sites', 'Shifts', 'Payroll', 'Absences', 'Notifications'];

    $layer = static fn (string $name, string $regex): Layer => Layer::withName($name)
        ->collectors(ClassLikeConfig::create($regex));

    $clock = $layer('Clock', '^Psr\\Clock\\');
    $framework = $layer('Framework', '^(?!Psr\\Clock\\)(Symfony|Doctrine|Psr|Monolog|OpenSpout)\\');
    $kernel = $layer('Kernel', '^App\\Kernel$');

    // Console commands that fill the demo: they may touch every module.
    $demo = $layer('Demo', '^App\\Demo\\');

    $shared = [];
    foreach (['Domain', 'Application', 'Infrastructure', 'Presentation'] as $name) {
        $shared[$name] = $layer('Shared.'.$name, '^App\\Shared\\'.$name.'\\');
    }

    $contracts = [];
    foreach ($modules as $module) {
        $contracts[$module] = $layer($module.'.Contract', '^App\\'.$module.'\\Contract\\');
    }

    $config
        ->paths('src')
        ->cacheFile('.deptrac.cache')
        ->layers($framework, $clock, $kernel, $demo, ...array_values($shared), ...array_values($contracts))
        ->rulesets(
            Ruleset::forLayer($kernel)->accesses($framework),
            Ruleset::forLayer($shared['Application'])->accesses($shared['Domain'], $clock),
            Ruleset::forLayer($shared['Infrastructure'])->accesses($shared['Application'], $shared['Domain'], $clock, $framework),
            Ruleset::forLayer($shared['Presentation'])->accesses($shared['Infrastructure'], $shared['Application'], $shared['Domain'], $framework),
        );

    $everything = [$framework, $clock, ...array_values($shared), ...array_values($contracts)];

    foreach ($modules as $module) {
        $domain = $layer($module.'.Domain', '^App\\'.$module.'\\Domain\\');
        $application = $layer($module.'.Application', '^App\\'.$module.'\\Application\\');
        $infrastructure = $layer($module.'.Infrastructure', '^App\\'.$module.'\\Infrastructure\\');
        $presentation = $layer($module.'.Presentation', '^App\\'.$module.'\\Presentation\\');
        $public = array_values($contracts);

        $config
            ->rulesets(Ruleset::forLayer($contracts[$module])->accesses($shared['Domain']))
            ->layers($domain, $application, $infrastructure, $presentation)
            ->rulesets(
                Ruleset::forLayer($domain)->accesses($shared['Domain']),
                Ruleset::forLayer($application)->accesses($domain, $shared['Domain'], $shared['Application'], $clock, ...$public),
                Ruleset::forLayer($infrastructure)->accesses($application, $domain, $shared['Domain'], $shared['Application'], $shared['Infrastructure'], $clock, $framework, ...$public),
                Ruleset::forLayer($presentation)->accesses($application, $shared['Domain'], $shared['Application'], $framework, ...$public),
            );
        array_push($everything, $domain, $application, $infrastructure);
    }
    $config->rulesets(Ruleset::forLayer($demo)->accesses(...$everything));
};
