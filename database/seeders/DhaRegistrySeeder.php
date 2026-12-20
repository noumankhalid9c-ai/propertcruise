<?php

namespace Database\Seeders;

use App\Models\DhaBlock;
use App\Models\DhaPhase;
use App\Models\DhaSubproject;
use Illuminate\Database\Seeder;

class DhaRegistrySeeder extends Seeder
{
    public function run(): void
    {
        $phases = [
            ['code' => '1', 'name' => 'Phase 1', 'aliases' => ['phase 1', 'phase-1', 'phase1', 'ph 1', 'ph-1', 'ph1', 'ph-1c', 'dha 1', 'p1'], 'blocks' => ['A','B','C','D','E','J','K','L','M','N','P']],
            ['code' => '2', 'name' => 'Phase 2', 'aliases' => ['phase 2', 'phase-2', 'phase2', 'ph 2', 'ph-2', 'ph2', 'ph-2c', 'dha 2', 'p2'], 'blocks' => ['Q','R','S','T','U','V']],
            ['code' => '3', 'name' => 'Phase 3', 'aliases' => ['phase 3', 'phase-3', 'phase3', 'ph 3', 'ph-3', 'ph3', 'dha 3', 'p3'], 'blocks' => ['W','X','XX','Y','Z']],
            ['code' => '4', 'name' => 'Phase 4', 'aliases' => ['phase 4', 'phase-4', 'phase4', 'ph 4', 'ph-4', 'ph4', 'dha 4', 'p4'], 'blocks' => ['AA','BB','CC','DD','EE','FF','GG','HH','JJ','KK'], 'commercial' => ['CCA','CCA-DD','CCA-FF']],
            ['code' => '5', 'name' => 'Phase 5', 'aliases' => ['phase 5', 'phase-5', 'phase5', 'ph 5', 'ph-5', 'ph5', 'dha 5', 'p5'], 'blocks' => ['A','AA','B','C','D','E','F','G','H','J','JJ','K','L','M','B Extension','M Extension'], 'commercial' => ['CCA','CCA1','CCA2']],
            ['code' => '6', 'name' => 'Phase 6', 'aliases' => ['phase 6', 'phase-6', 'phase6', 'ph 6', 'ph-6', 'ph6', 'dha 6', 'p6'], 'blocks' => ['A','B','C','D','E','F','G','H','J','K','L','M','N'], 'commercial' => ['MB','CCA','CCA1','CCA2']],
            ['code' => '7', 'name' => 'Phase 7', 'aliases' => ['phase 7', 'phase-7', 'phase7', 'ph 7', 'ph-7', 'ph7', 'dha 7', 'p7'], 'blocks' => ['P','Q','R','S','T','U','V','W','X','Y','Z'], 'commercial' => ['Z1','Z2','CCA','CCA1','CCA2','CCA3','CCA4','CCA5','CCA6']],
            ['code' => '8', 'name' => 'Phase 8', 'aliases' => ['phase 8', 'phase-8', 'phase8', 'ph 8', 'ph-8', 'ph8', 'ph-8c', 'dha 8', 'p8'], 'blocks' => ['A','B','C','CEX','D','E','F','G','H','J','K','L','M','N','P','Q','R','S','T','U','V','W','X','Y'], 'commercial' => ['CCA','CCA1','CCA2','CCA3','CCA4']],
            ['code' => '9_town', 'name' => 'Phase 9 Town', 'aliases' => ['phase 9 town', 'phase-9 town', 'phase 9town', 'phase 9 towan', '9 town', '9town', '9 towan', '9 - town', '9-town', 'p9 town', 'dha 9 town', 'dha phase 9 town', 'phase 9t', '9t', 'town'], 'blocks' => ['A','B','C','D','E']],
            ['code' => '9_prism', 'name' => 'Phase 9 Prism', 'aliases' => ['phase 9 prism', 'phase-9 prism', 'phase 9prism', '9 prism', '9prism', '9 - prism', '9-prism', 'prism 9', 'prism9', '9p', 'phase 9p', 'phase-9p', 'dha 9 prism', 'dha phase 9 prism', 'dha ph 9 prism', 'dha 9p', 'phase 9 p', 'ha 9prism', 'prism'], 'blocks' => ['A','B','C','CZ1','CZ2','CZ3','D','E','F','G','H','J','K','L','M','N','OC','P','Q','R','Zone 1','Zone 2','Zone 3','Oval Inner'], 'commercial' => ['CCA']],
            ['code' => '10', 'name' => 'Phase 10', 'aliases' => ['phase 10', 'phase-10', 'ph 10', 'ph-10', 'dha 10', 'p10', 'phase 10 affidavit', 'phase 10 allocation'], 'blocks' => []],
            ['code' => '11', 'name' => 'Phase 11 Rahbar', 'aliases' => ['dha rahbar', 'dha rahber', 'rahbar', 'rahber', 'phase 11', 'phase-11', 'ph 11', 'p11', 'dha 11', 'phase 11 rahbar', 'phase 11 rehbar'], 'blocks' => []],
            ['code' => '12', 'name' => 'Phase 12 EME', 'aliases' => ['dha eme', 'eme', 'phase 12', 'phase-12', 'dha phase 12', 'ph 12', 'p12'], 'blocks' => ['A','B','C','D','E','F','G','H','J']],
        ];

        foreach ($phases as $pData) {
            $phase = DhaPhase::updateOrCreate(
                ['code' => $pData['code']],
                ['canonical_name' => $pData['name'], 'aliases' => $pData['aliases'], 'is_active' => true, 'is_verified' => true]
            );

            foreach ($pData['blocks'] as $blk) {
                $cat = str_contains($blk, 'Extension') ? 'extension' : 'residential';
                DhaBlock::firstOrCreate(
                    ['dha_phase_id' => $phase->id, 'code' => $blk],
                    ['category' => $cat, 'is_active' => true, 'is_verified' => true]
                );
            }

            foreach (($pData['commercial'] ?? []) as $commBlk) {
                DhaBlock::firstOrCreate(
                    ['dha_phase_id' => $phase->id, 'code' => $commBlk],
                    ['category' => 'commercial', 'is_active' => true, 'is_verified' => true]
                );
            }
        }

        // Phase 8 Subprojects
        $ph8 = DhaPhase::where('code', '8')->firstOrFail();
        $ph8Subs = [
            ['name' => 'Phase 8 Main', 'cat' => 'residential', 'aliases' => ['phase 8 main', 'dha phase 8 main']],
            ['name' => 'Phase 8 Extension', 'cat' => 'extension', 'aliases' => ['phase 8 extension', '8 extension', 'ph 8 ext', 'phase 8 ext'], 'blocks' => ['AA','AB','AC','AD','AE','AF','AG']],
            ['name' => 'Phase 8 Ivy Green', 'cat' => 'residential', 'aliases' => ['phase 8 ivy green', 'dha phase 8 ivy', 'phase 8 ivy', 'phase-8 ivy', 'ph8 ivy green', 'ivy green', 'ivy'], 'blocks' => ['Z1','Z2','Z3','Z4','Z5','Z6']],
            ['name' => 'Phase 8 Air Avenue', 'cat' => 'residential', 'aliases' => ['air avenue', 'phase 8 air avenue']],
            ['name' => 'Phase 8 Ex Park View', 'cat' => 'residential', 'aliases' => ['ex park view', 'ex-park view', 'park view', 'phase 8 ex park view']],
            ['name' => 'Phase 8 CBW', 'cat' => 'commercial', 'aliases' => ['cbw', 'central business ward', 'phase 8 cbw']],
            ['name' => 'Phase 8 Broadway', 'cat' => 'commercial', 'aliases' => ['broadway commercial', 'dha phase 8 broadway', 'phase 8 broadway', 'broadway']],
        ];

        foreach ($ph8Subs as $subData) {
            $sub = DhaSubproject::updateOrCreate(
                ['dha_phase_id' => $ph8->id, 'canonical_name' => $subData['name']],
                ['category' => $subData['cat'], 'aliases' => $subData['aliases'], 'is_active' => true, 'is_verified' => true]
            );
            foreach (($subData['blocks'] ?? []) as $blk) {
                DhaBlock::updateOrCreate(
                    ['dha_phase_id' => $ph8->id, 'code' => $blk],
                    ['dha_subproject_id' => $sub->id, 'category' => $subData['cat'], 'is_active' => true, 'is_verified' => true]
                );
            }
        }

        // Phase 11 Rahbar Sectors (Rahbar 1..5)
        $ph11 = DhaPhase::where('code', '11')->firstOrFail();
        $rahbarSectors = [
            ['name' => 'Rahbar 1', 'aliases' => ['rahbar 1', 'rahbar sector 1', 'sector 1'], 'blocks' => ['1A','1B','1C','1D','1E']],
            ['name' => 'Rahbar 2', 'aliases' => ['rahbar 2', 'rahbar sector 2', 'sector 2'], 'blocks' => ['2F','2G','2H','2I','2J','2K','2L','2M','2N','2P']],
            ['name' => 'Rahbar 3', 'aliases' => ['rahbar 3', 'rahbar sector 3', 'sector 3'], 'blocks' => ['3A','3B']],
            ['name' => 'Rahbar 4', 'aliases' => ['rahbar 4', 'rahbar sector 4', 'sector 4'], 'blocks' => ['4Q','4R','4S']],
            ['name' => 'Rahbar 5', 'aliases' => ['rahbar 5', 'rahbar sector 5', 'sector 5'], 'blocks' => ['5T','5U','5V','5W','5X']],
        ];

        foreach ($rahbarSectors as $secData) {
            $sub = DhaSubproject::updateOrCreate(
                ['dha_phase_id' => $ph11->id, 'canonical_name' => $secData['name']],
                ['category' => 'sector', 'aliases' => $secData['aliases'], 'is_active' => true, 'is_verified' => true]
            );
            foreach ($secData['blocks'] as $blk) {
                DhaBlock::updateOrCreate(
                    ['dha_phase_id' => $ph11->id, 'code' => $blk],
                    ['dha_subproject_id' => $sub->id, 'category' => 'sector', 'is_active' => true, 'is_verified' => true]
                );
            }
        }
    }
}
