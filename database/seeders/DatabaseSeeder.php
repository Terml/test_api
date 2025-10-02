<?php

namespace Database\Seeders;

use App\Models\Activity;
use App\Models\Building;
use App\Models\Organization;
use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    /**
     * Seed the application's database.
     */
    public function run(): void
    {
        $buildings = [
            [
                'address' => 'г. Москва, ул. Ленина 1, офис 3',
                'latitude' => 55.7558,
                'longitude' => 37.6176,
            ],
            [
                'address' => 'г. Москва, ул. Тверская 15, этаж 2',
                'latitude' => 55.7616,
                'longitude' => 37.6094,
            ],
            [
                'address' => 'г. Москва, ул. Арбат 25, подъезд 1',
                'latitude' => 55.7522,
                'longitude' => 37.5914,
            ],
        ];
        $createdBuildings = [];
        foreach ($buildings as $buildingData) {
            $createdBuildings[] = Building::create($buildingData);
        }
        $food = Activity::create([
            'name' => 'Еда',
            'slug' => 'food',
            'level' => 1,
            'sort_order' => 1,
        ]);
        $automotive = Activity::create([
            'name' => 'Автомобили',
            'slug' => 'automotive',
            'level' => 1,
            'sort_order' => 2,
        ]);
        $services = Activity::create([
            'name' => 'Услуги',
            'slug' => 'services',
            'level' => 1,
            'sort_order' => 3,
        ]);
        $meat = Activity::create([
            'name' => 'Мясная продукция',
            'slug' => 'meat-products',
            'parent_id' => $food->id,
            'level' => 2,
            'sort_order' => 1,
        ]);
        $dairy = Activity::create([
            'name' => 'Молочная продукция',
            'slug' => 'dairy-products',
            'parent_id' => $food->id,
            'level' => 2,
            'sort_order' => 2,
        ]);
        $bakery = Activity::create([
            'name' => 'Хлебобулочные изделия',
            'slug' => 'bakery',
            'parent_id' => $food->id,
            'level' => 2,
            'sort_order' => 3,
        ]);
        $trucks = Activity::create([
            'name' => 'Грузовые автомобили',
            'slug' => 'trucks',
            'parent_id' => $automotive->id,
            'level' => 2,
            'sort_order' => 1,
        ]);
        $passenger = Activity::create([
            'name' => 'Легковые автомобили',
            'slug' => 'passenger-cars',
            'parent_id' => $automotive->id,
            'level' => 2,
            'sort_order' => 2,
        ]);
        $parts = Activity::create([
            'name' => 'Запчасти',
            'slug' => 'car-parts',
            'parent_id' => $passenger->id,
            'level' => 3,
            'sort_order' => 1,
        ]);
        $accessories = Activity::create([
            'name' => 'Аксессуары',
            'slug' => 'car-accessories',
            'parent_id' => $passenger->id,
            'level' => 3,
            'sort_order' => 2,
        ]);
        $repair = Activity::create([
            'name' => 'Ремонт и обслуживание',
            'slug' => 'car-repair',
            'parent_id' => $passenger->id,
            'level' => 3,
            'sort_order' => 3,
        ]);
        $beauty = Activity::create([
            'name' => 'Красота и здоровье',
            'slug' => 'beauty-health',
            'parent_id' => $services->id,
            'level' => 2,
            'sort_order' => 1,
        ]);
        $education = Activity::create([
            'name' => 'Образование',
            'slug' => 'education',
            'parent_id' => $services->id,
            'level' => 2,
            'sort_order' => 2,
        ]);
        $organizations = [
            [
                'name' => 'ООО "Рога и Копыта"',
                'phones' => ['+7 (495) 123-45-67', '+7 (495) 123-45-68', '+7 (926) 123-45-69'],
                'activities' => [$meat->id, $dairy->id],
                'building_id' => $createdBuildings[0]->id,
            ],
            [
                'name' => 'АвтоМир',
                'phones' => ['+7 (495) 555-12-34', '+7 (495) 555-12-35'],
                'activities' => [$trucks->id, $parts->id, $accessories->id],
                'building_id' => $createdBuildings[1]->id,
            ],
            [
                'name' => 'Салон красоты "Элегант"',
                'phones' => ['+7 (495) 777-88-99'],
                'activities' => [$beauty->id],
                'building_id' => $createdBuildings[2]->id,
            ],
            [
                'name' => 'Автосервис "Мастер"',
                'phones' => ['+7 (495) 999-11-22', '+7 (495) 999-11-23'],
                'activities' => [$repair->id, $parts->id],
                'building_id' => $createdBuildings[0]->id,
            ],
            [
                'name' => 'Пекарня "Свежий хлеб"',
                'phones' => ['+7 (495) 333-44-55'],
                'activities' => [$bakery->id, $dairy->id],
                'building_id' => $createdBuildings[1]->id,
            ],
            [
                'name' => 'Учебный центр "Знания"',
                'phones' => ['+7 (495) 666-77-88', '+7 (495) 666-77-89'],
                'activities' => [$education->id],
                'building_id' => $createdBuildings[2]->id,
            ],
        ];
        foreach ($organizations as $orgData) {
            $activities = $orgData['activities'];
            $allActivities = collect($activities);
            foreach ($activities as $activityId) {
                $activity = Activity::find($activityId);
                if ($activity && $activity->parent_id) {
                    if (!in_array($activity->parent_id, $allActivities->toArray())) {
                        $allActivities->push($activity->parent_id);
                    }
                    $parentActivity = Activity::find($activity->parent_id);
                    if ($parentActivity && $parentActivity->parent_id) {
                        if (!in_array($parentActivity->parent_id, $allActivities->toArray())) {
                            $allActivities->push($parentActivity->parent_id);
                        }
                    }
                }
            }
            $orgData['activities'] = $allActivities->unique()->values()->toArray();
            Organization::create($orgData);
        }
        $this->command->info('Тестовые данные успешно созданы!');
        $this->command->info('Создано:');
        $this->command->info('- ' . count($createdBuildings) . ' зданий');
        $this->command->info('- ' . Activity::count() . ' активностей');
        $this->command->info('- ' . count($organizations) . ' организаций');
    }
}
