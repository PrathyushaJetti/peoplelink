<?php include('header.php'); // the header's Services menu fills $plSvc, so this page always lists the same services
$svText = [
    'Matrimony' => 'Find a match within your community', 'Member & Family Registration' => 'Add yourself and your family members',
    'Community Members' => 'See the members of your community', 'Family Tree' => 'Build and view your family tree',
    'Community Jobs' => 'Jobs posted by your community', 'Global Jobs' => 'Jobs open to every community',
    'Career Opportunities' => 'Search, apply or post a job', 'Professional & Business Directory' => 'Doctors, lawyers, shops and services',
    'Marketplace' => 'Buy and sell property, vehicles and more', 'Events & Advertisements' => 'Community events and offers',
    'Emergency & Education Help' => 'Ask for help or offer it', 'Near Me' => 'People and businesses close to you',
    'Community Leadership' => 'Leaders serving your community', 'Global Leadership' => 'Leaders across all communities',
]; ?>
<main class="sv">
    <div class="sv-wrap">
        <h1>All services</h1>
        <p class="sv-lead">Choose a service to open it.<?php if (empty($_SESSION['uid'])): ?> Most services ask you to log in first.<?php endif; ?></p>
        <div class="sv-grid">
            <?php foreach ($plSvc as [$svName, $svIcon, $svUrl, $svFree]): ?>
            <a href="<?= htmlspecialchars($svUrl, ENT_QUOTES, 'UTF-8') ?>" class="sv-card">
                <i class="fa-solid <?= $svIcon ?>" aria-hidden="true"></i>
                <span><strong><?= htmlspecialchars($svName, ENT_QUOTES, 'UTF-8') ?></strong><small><?= htmlspecialchars($svText[$svName] ?? '', ENT_QUOTES, 'UTF-8') ?></small></span>
                <?php if ($svFree): ?><em>FREE</em><?php endif; ?>
            </a>
            <?php endforeach; ?>
        </div>
    </div>
</main>
<style>
.sv { background: #f4f8fc; padding: 40px 0 64px; font-family: Inter, sans-serif; }
.sv-wrap { max-width: 1240px; margin: 0 auto; padding: 0 20px; }
.sv h1 { margin: 0 0 6px; font: 800 34px/1.2 Manrope, sans-serif; color: #092B4C; }
.sv-lead { margin: 0 0 26px; font-size: 16px; color: #425d70; }
.sv-grid { display: grid; grid-template-columns: repeat(3, 1fr); gap: 16px; }
.sv-card { position: relative; display: flex; align-items: center; gap: 16px; padding: 20px; background: #fff; border: 1px solid #dfe9f2; border-radius: 16px; color: #092B4C; text-decoration: none; transition: border-color .2s, box-shadow .2s; }
.sv-card:hover { border-color: #1689CF; box-shadow: 0 10px 24px rgba(9,43,76,.1); color: #092B4C; }
.sv-card:focus-visible { outline: 3px solid #1689CF; outline-offset: 2px; }
.sv-card i { flex: none; width: 52px; height: 52px; display: flex; align-items: center; justify-content: center; border-radius: 14px; background: #e8f3fb; color: #07579D; font-size: 21px; }
.sv-card span { flex: 1; min-width: 0; }
.sv-card strong { display: block; font: 800 16.5px/1.3 Manrope, sans-serif; }
.sv-card small { display: block; margin-top: 3px; font-size: 13.5px; line-height: 1.4; color: #55697d; }
.sv-card em { align-self: flex-start; font: 800 10.5px Inter, sans-serif; color: #14704f; background: #eaf8f2; border-radius: 20px; padding: 4px 8px; }
@media (max-width: 1000px) { .sv-grid { grid-template-columns: 1fr 1fr; } }
@media (max-width: 640px) { .sv { padding: 26px 0 44px; } .sv h1 { font-size: 27px; } .sv-grid { grid-template-columns: 1fr; gap: 12px; } .sv-card { padding: 16px; } }
</style>
<?php include('footer.php'); ?>
