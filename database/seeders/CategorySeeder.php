<?php

namespace Database\Seeders;

use App\Models\Category;
use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;

class CategorySeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        $cat = ['Web Development', 'Mobile App Development', 'Digital Marketing', 'Graphic Design', 'Content Writing', 'SEO Services', 'E-commerce Solutions', 'Cloud Services', 'IT Consulting', 'Cybersecurity Solutions'];
        
        foreach($cat as $c){
            Category::create([
                'name' => $c,
            ]);
        }
    }
}
