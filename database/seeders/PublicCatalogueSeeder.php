<?php

namespace Database\Seeders;

use App\Models\Banner;
use App\Models\Instructor;
use App\Models\SiteSetting;
use App\Models\Training;
use App\Models\TrainingCategory;
use App\Models\TrainingSession;
use App\Models\Venue;
use Carbon\CarbonImmutable;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;

class PublicCatalogueSeeder extends Seeder
{
    public function run(): void
    {
        if (! app()->environment(['local', 'testing'])) {
            throw new \LogicException('The demonstration catalogue can only be seeded locally or in tests.');
        }

        foreach (['workplace-training', 'first-aid', 'fire-safety'] as $image) {
            Storage::disk('public')->put("demo/$image.webp", file_get_contents(public_path("images/demo/$image.webp")));
        }

        DB::transaction(function (): void {
            $categories = [];
            foreach ([
                'workplace-safety' => ['Workplace Safety', 'Awareness, risk assessment and safer working practices.'],
                'first-aid-response' => ['First Aid & Response', 'Preparedness, response awareness and practical team learning.'],
                'fire-safety' => ['Fire Safety', 'Fire prevention, evacuation awareness and emergency planning.'],
                'technical-safety' => ['Technical Safety', 'Safety awareness for technical and maintenance roles.'],
            ] as $slug => [$name, $description]) {
                $categories[$slug] = TrainingCategory::firstOrCreate(['slug' => $slug], compact('name', 'description'));
            }

            $venues = collect([
                ['name' => 'Central Learning Centre', 'city' => 'Shah Alam', 'state' => 'Selangor'],
                ['name' => 'Northern Training Hub', 'city' => 'George Town', 'state' => 'Penang'],
                ['name' => 'Southern Learning Centre', 'city' => 'Johor Bahru', 'state' => 'Johor'],
            ])->map(fn (array $data) => Venue::firstOrCreate(['name' => $data['name']], $data + [
                'capacity' => 24, 'address' => 'Level 3, Training Complex',
            ]));
            $instructor = Instructor::firstOrCreate(['email' => 'aina.instructor@example.test'], [
                'name' => 'Aina Rahman', 'biography' => 'Senior workplace safety facilitator and training instructor.',
            ]);

            $programmes = [
                ['working-at-height', 'Working at Height Safety Training', 'workplace-safety', 480, 45000, 'workplace-training',
                    'Build awareness of work-at-height risks, planning and the purpose of protective equipment.',
                    'Recognise typical work-at-height hazards.\nUnderstand the purpose of planning, supervision and equipment inspection.',
                    'Identify common risk factors.\nDiscuss appropriate questions to raise before work begins.'],
                ['workplace-first-aid', 'First Aid and CPR', 'first-aid-response', 960, 68000, 'first-aid',
                    'An introductory learning programme for workplace first-aid awareness and emergency preparedness.',
                    'Understand the role and limitations of a workplace first aider.\nExplore emergency response and the use of training equipment.',
                    'Describe the workplace response process.\nIdentify further supervised practical learning needs.'],
                ['fire-safety-awareness', 'Fire Safety Awareness', 'fire-safety', 480, 32000, 'fire-safety',
                    'Explore fire prevention, emergency communication and the principles of an orderly evacuation.',
                    'Recognise common workplace fire hazards.\nUnderstand emergency communication and evacuation responsibilities.',
                    'Identify features of an evacuation plan.\nExplain the purpose of workplace fire prevention checks.'],
                ['occupational-safety-health', 'Occupational Safety and Health', 'workplace-safety', 960, 75000, 'workplace-training',
                    'A practical introduction to workplace safety awareness, responsibilities and risk assessment concepts.',
                    'Explore the foundations of a workplace safety culture.\nDiscuss hazard recognition and reporting practices.',
                    'Recognise routine workplace hazards.\nExplain how teams can contribute to safer working practices.'],
                ['emergency-response-training', 'Emergency Response Training', 'first-aid-response', 480, 52000, 'first-aid',
                    'Help your team understand emergency roles, communication and coordinated response planning.',
                    'Understand the purpose of an emergency response plan.\nExplore team roles, communication and scenario discussions.',
                    'Identify team responsibilities during an exercise.\nRecognise opportunities to improve workplace preparedness.'],
                ['basic-electrical-safety', 'Basic Electrical Safety', 'technical-safety', 480, 39000, 'workplace-training',
                    'Develop awareness of common electrical hazards and the importance of authorized, competent work.',
                    'Recognise common electrical safety concerns.\nUnderstand reporting, access restrictions and the role of competent personnel.',
                    'Identify situations that require escalation.\nExplain the limits of awareness training for technical work.'],
            ];

            foreach ($programmes as $index => [$slug, $title, $category, $duration, $fee, $image, $summary, $objectives, $outcomes]) {
                $training = Training::updateOrCreate(['slug' => $slug], [
                    'title' => $title, 'training_category_id' => $categories[$category]->id,
                    'short_description' => $summary,
                    'description' => '<p>'.e($summary).'</p><p>This programme combines facilitated discussion, guided examples and supervised learning activities to support practical workplace application.</p>',
                    'objectives' => str_replace('\\n', "\n", $objectives),
                    'learning_outcomes' => str_replace('\\n', "\n", $outcomes),
                    'target_participants' => 'Employees, team leaders and supervisors seeking introductory workplace awareness relevant to their roles.',
                    'prerequisites' => 'An introductory programme. Participants should review the intended audience and any employer requirements before choosing training.',
                    'duration_minutes' => $duration, 'fee_cents' => $fee, 'delivery_type' => 'physical',
                    'default_capacity' => 24, 'status' => 'published', 'is_featured' => $index < 3, 'is_demo' => true,
                    'thumbnail_path' => "demo/$image.webp", 'cover_path' => "demo/$image.webp",
                    'registration_instructions' => 'Review session dates and entry requirements before submitting your registration.',
                ]);

                foreach ([0, 14] as $offset) {
                    $start = CarbonImmutable::parse('2026-11-16 09:00', 'Asia/Kuala_Lumpur')->addDays($index * 2 + $offset)->utc();
                    TrainingSession::firstOrCreate(['training_id' => $training->id, 'starts_at' => $start], [
                        'ends_at' => $start->addDays((int) ceil($duration / 480) - 1)->addHours(8),
                        'registration_deadline' => $start->subDays(2),
                        'venue_id' => $venues[($index + ($offset > 0 ? 1 : 0)) % $venues->count()]->id,
                        'instructor_id' => $instructor->id, 'capacity' => 24, 'status' => 'open',
                    ]);
                }
            }

            Banner::firstOrCreate(['title' => 'Safer workplaces. Stronger teams.'], [
                'description' => 'Build practical skills, explore new possibilities and find the right workplace training for your team.',
                'image_path' => 'demo/workplace-training.webp', 'alt_text' => 'Professionals in a workplace learning workshop',
                'cta_label' => 'Explore training programmes', 'cta_url' => '/trainings', 'sort_order' => 1, 'is_active' => true, 'is_demo' => true,
            ]);
            Banner::firstOrCreate(['title' => 'Be ready for the moments that matter.'], [
                'description' => 'Explore first aid and emergency response learning. Clear programme information helps you plan the next step.',
                'image_path' => 'demo/first-aid.webp', 'alt_text' => 'First aid training classroom and practice equipment',
                'training_id' => Training::where('slug', 'workplace-first-aid')->firstOrFail()->id,
                'cta_label' => 'Explore first aid training', 'sort_order' => 2, 'is_active' => true, 'is_demo' => true,
            ]);

            foreach ([
                'company.about' => 'Browse clearly presented programmes, compare available schedules and review the learning objectives that matter to your team.',
                'company.email' => 'training@example.test',
                'company.location' => 'Shah Alam, Selangor',
                'company.footer' => 'Practical learning. Clear choices. Explore workplace training designed around the skills that help teams move forward.',
            ] as $key => $value) {
                SiteSetting::firstOrCreate(['key' => $key], ['value' => $value]);
            }
        });
    }
}
