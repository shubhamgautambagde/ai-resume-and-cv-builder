<?php
declare(strict_types=1);

namespace App\Controllers;

use App\Core\Config;
use App\Core\Database;
use App\Core\Flash;
use App\Core\Request;
use App\Core\Response;
use App\Core\Validator;
use App\Models\PlanRepository;
use App\Services\AuditService;
use App\Services\Mailer;
use App\Services\RateLimiter;

final class PublicController extends BaseController
{
    public function home(Request $request): Response
    {
        return $this->view('public/home', [
            'pageTitle' => app_name() . ' — build an ATS-friendly resume',
            'metaDescription' => 'Create a clean, one-column ATS-friendly resume, get wording suggestions, match a job description and share a printable version.',
        ], 'public');
    }

    public function features(Request $request): Response
    {
        return $this->view('public/features', [
            'pageTitle' => 'Features',
            'metaDescription' => 'Wizard, wording suggestions, job-description matching, layouts, print-ready preview, version history and private share links.',
        ], 'public');
    }

    public function pricing(Request $request): Response
    {
        $plans = PlanRepository::all();
        if (!$plans) {
            $plans = [
                ['key' => 'free', 'name' => 'Free', 'price_monthly' => '0.00', 'currency' => 'INR',
                 'features_json' => json_encode(['ATS one-column template', 'Local wording suggestions', 'Browser print / PDF'])],
                ['key' => 'pro', 'name' => 'Pro', 'price_monthly' => '999.00', 'currency' => 'INR',
                 'features_json' => json_encode(['All premium layouts', 'Cover letters', 'More suggestions'])],
            ];
        }
        return $this->view('public/pricing', [
            'pageTitle' => 'Pricing',
            'metaDescription' => 'Free starter resume builder; Pro adds premium layouts, cover letters and higher monthly suggestion limits.',
            'plans' => $plans,
        ], 'public');
    }

    public function faq(Request $request): Response
    {
        return $this->view('public/faq', ['pageTitle' => 'Frequently asked questions'], 'public');
    }

    public function contact(Request $request): Response
    {
        return $this->view('public/contact', ['pageTitle' => 'Contact & help'], 'public');
    }

    public function contactSend(Request $request): Response
    {
        $allowed = RateLimiter::check('contact', $request->ip(), 5, 600);
        if (!$allowed) {
            Flash::set('error', 'Too many messages sent from your network. Please try later.');
            return $this->redirect('/contact');
        }
        $validator = Validator::make($request->body, [
            'name'    => 'required|max:120',
            'email'  => 'required|email',
            'subject' => 'required|max:190',
            'body'    => 'required|min:10|max:4000',
        ]);
        if (!$validator->passes()) {
            Flash::setOld($request->body);
            foreach ($validator->errors() as $error) {
                Flash::set('error', $error);
            }
            return $this->redirect('/contact');
        }

        Database::query(
            'INSERT INTO contact_messages (name, email, subject, body, status, ip_hash, created_at)
             VALUES (?, ?, ?, ?, "new", ?, NOW())',
            [
                (string)$request->input('name'),
                (string)$request->input('email'),
                (string)$request->input('subject'),
                (string)$request->input('body'),
                hash('sha256', $request->ip()),
            ]
        );
        Mailer::send(
            (string)Config::get('app.support_email', 'support@example.com'),
            'Contact: ' . (string)$request->input('subject'),
            "From: {$request->input('name')} <{$request->input('email')}>\n\n{$request->input('body')}"
        );
        Flash::set('success', 'Message received. We reply within two business days.');
        return $this->redirect('/contact');
    }

    public function privacy(Request $request): Response
    {
        return $this->view('public/privacy', ['pageTitle' => 'Privacy policy'], 'public');
    }

    public function terms(Request $request): Response
    {
        return $this->view('public/terms', ['pageTitle' => 'Terms of service'], 'public');
    }

    public function sitemap(Request $request): Response
    {
        $base = rtrim((string)Config::get('app.base_url', ''), '/');
        if ($base === '') {
            $base = (isset($_SERVER['HTTPS']) ? 'https' : 'http') . '://' . ($_SERVER['HTTP_HOST'] ?? 'localhost');
        }
        $paths = ['/', '/features', '/pricing', '/faq', '/contact', '/privacy', '/terms', '/login', '/register'];
        $xml = '<?xml version="1.0" encoding="UTF-8"?>' . "\n"
            . '<urlset xmlns="http://www.sitemaps.org/schemas/sitemap/0.9">' . "\n";
        foreach ($paths as $path) {
            $xml .= "  <url><loc>" . htmlspecialchars($base . $path, ENT_XML1) . "</loc><priority>0.6</priority></url>\n";
        }
        $xml .= '</urlset>' . "\n";
        return new Response($xml, 200, ['Content-Type' => 'application/xml; charset=UTF-8']);
    }

    public function robots(Request $request): Response
    {
        $base = rtrim((string)Config::get('app.base_url', ''), '/');
        if ($base === '') {
            $base = (isset($_SERVER['HTTPS']) ? 'https' : 'http') . '://' . ($_SERVER['HTTP_HOST'] ?? 'localhost');
        }
        $body = "User-agent: *\nDisallow: /dashboard\nDisallow: /resumes\nDisallow: /account\nDisallow: /admin\nDisallow: /wizard\nAllow: /\n\nSitemap: {$base}/sitemap.xml\n";
        return new Response($body, 200, ['Content-Type' => 'text/plain; charset=UTF-8']);
    }
}
