@extends('layouts.legal')
@section('title', 'Privacy Policy')
@section('body')
<div class="wrap">
    <nav class="toc" aria-label="Sections">
        <b>Sections</b>
        <a href="#who">1. Who we are</a>
        <a href="#roles">2. Our role under HIPAA</a>
        <a href="#collect">3. What we collect</a>
        <a href="#use">4. How we use it</a>
        <a href="#share">5. Who we share it with</a>
        <a href="#sms">6. Text messages (SMS)</a>
        <a href="#security">7. How we protect it</a>
        <a href="#keep">8. How long we keep it</a>
        <a href="#rights">9. Your choices and rights</a>
        <a href="#patients">10. If you are a patient</a>
        <a href="#children">11. Children</a>
        <a href="#changes">12. Changes</a>
        <a href="#contact">13. Contact us</a>
    </nav>
    <article class="doc">
        <button class="print" onclick="window.print()">Print or save as PDF</button>
        <p class="eyebrow">Privacy</p>
        <h1>Privacy Policy</h1>
        <div class="meta">
            <span>Effective {{ config('legal.privacy.effective') }}</span>
            <span>Version {{ config('legal.privacy.version') }}</span>
        </div>
        <p class="lead">This policy explains what information KassCare collects, why, who can see it, and the choices you have.</p>
        <div class="plain"><b>The short version:</b> care homes, agencies and providers use KassCare to look after people. The health information they put in belongs to them and their patients. We protect it under HIPAA, use it only to run KassCare, and we never sell it.</div>

        <h2 id="who">1. Who we are</h2>
        <p>KassCare is software for adult family homes, assisted living and other care facilities, home care agencies, caregivers, and the doctors, nurse practitioners and other providers who care for their residents and clients. KassCare is operated by {{ config('legal.company') }}, {{ config('legal.address') }}. This policy covers the KassCare website and app (app.kasscarehealth.com) and the KassCare pages of kassmtvusa.com.</p>

        <h2 id="roles">2. Our role under HIPAA</h2>
        <p>When a care home, agency or provider (our "Customer") puts residents' or patients' health information into KassCare, that information is <b>protected health information (PHI)</b>. Our Customer is responsible for it, and KassCare acts as their <b>business associate</b>. We sign a <a href="{{ route('legal.baa') }}">Business Associate Agreement</a> with every Customer, and we handle PHI only as that agreement and the HIPAA Rules allow. Where this policy and a Business Associate Agreement differ about PHI, the agreement controls.</p>

        <h2 id="collect">3. What we collect</h2>
        <table>
            <tr><th>Kind</th><th>Examples</th><th>Where it comes from</th></tr>
            <tr><td>Account information</td><td>Name, email, phone, role, organization, password (stored only as a secure hash), sign-in codes</td><td>You, or the administrator who invited you</td></tr>
            <tr><td>Resident and patient records (PHI)</td><td>Name, date of birth, diagnoses, care plans, care logs, visits, vital signs, medications and administrations, incidents, notes, documents, insurance details</td><td>Our Customers and their staff</td></tr>
            <tr><td>Work records</td><td>Shifts, visit check-in and check-out times, and the device location at check-in and check-out (used to verify visits)</td><td>Caregivers' devices, when they check in or out</td></tr>
            <tr><td>Billing information</td><td>Subscription plan and status. Card details are handled by our payment processor; KassCare does not store full card numbers.</td><td>You and our payment processor</td></tr>
            <tr><td>Provider billing details</td><td>NPI, taxonomy, Tax ID (stored encrypted), billing address, fee schedule, claims and payments</td><td>Providers</td></tr>
            <tr><td>Technical and security data</td><td>Sign-in times, IP address, browser type, pages opened in patient records (access log), error logs</td><td>Collected automatically to keep KassCare secure</td></tr>
            <tr><td>Messages to us</td><td>Support requests, demo requests and contact forms</td><td>You</td></tr>
        </table>

        <h2 id="use">4. How we use it</h2>
        <ul>
            <li>To run KassCare for our Customers: records, scheduling, visit verification, medication records, messaging, alerts, reports, family portal access, and claims and eligibility checks.</li>
            <li>To keep accounts and records secure: two-step sign-in, automatic sign-out, access logs, fraud and spam prevention, backups.</li>
            <li>To send service messages: sign-in codes, invitations, password resets, reminders, alerts and billing notices.</li>
            <li>To support you when you ask for help.</li>
            <li>To bill for subscriptions.</li>
            <li>To improve KassCare, using de-identified or aggregate information only.</li>
            <li>To meet legal duties.</li>
        </ul>
        <p>We <b>do not sell</b> personal information or PHI, we do not use PHI for advertising or marketing, and we do not use PHI to train artificial-intelligence models for anyone else.</p>

        <h2 id="share">5. Who we share it with</h2>
        <ul>
            <li><b>People in your organization</b> whom your administrator gives access, limited by their role (for example, a caregiver sees their assigned residents).</li>
            <li><b>Providers and family members</b> only when the Customer connects them (for example, linking a provider to a facility, or giving a family member portal access).</li>
            <li><b>Service providers who help us run KassCare</b>, under written agreements that protect the information, including a Business Associate Agreement wherever PHI is involved. These include cloud hosting and database services, email delivery, payment processing, and a health care claims clearinghouse (used only when a provider sends claims). We will give our Customers the current list on request.</li>
            <li><b>Health plans and payers</b>, through the clearinghouse, only when a provider sends a claim or checks coverage.</li>
            <li><b>When the law requires it</b>, such as a valid court order, or to protect someone's safety where the law allows.</li>
            <li><b>If KassCare is sold or merged</b>, to the new owner, who must keep the same protections.</li>
        </ul>

        <h2 id="sms">6. Text messages (SMS)</h2>
        <p>If you agree to receive text messages, KassCare may send appointment and visit reminders, visit updates, care coordination messages, provider communications, sign-in codes, billing reminders and account alerts. Message frequency varies. Message and data rates may apply. Reply <b>STOP</b> to opt out or <b>HELP</b> for help. We do not sell or share mobile phone numbers or SMS consent with third parties for their marketing or promotional purposes.</p>

        <h2 id="security">7. How we protect it</h2>
        <ul>
            <li>Encrypted connections (HTTPS) for all traffic, and encryption of sensitive fields such as Tax IDs.</li>
            <li>Two-step sign-in, automatic sign-out after 15 minutes without activity, and role-based access.</li>
            <li>A log of who opened each patient record.</li>
            <li>Nightly backups, with encrypted off-site copies.</li>
            <li>Limited staff access to production systems, and confidentiality duties for everyone who has it.</li>
        </ul>
        <p>No system is perfectly secure. If a breach affects PHI, we notify the Customer as our Business Associate Agreement requires, so they can notify affected people.</p>

        <h2 id="keep">8. How long we keep it</h2>
        <p>We keep records while the Customer's account is active, because care homes and providers must keep records for years under state and federal law. When an account closes, the Customer may export their records for 30 days. We then delete or return them, and backups expire within 90 days, unless the law requires us to keep something longer.</p>

        <h2 id="rights">9. Your choices and rights</h2>
        <ul>
            <li>You can see and update your account details in the app, or ask us to.</li>
            <li>You can opt out of text messages at any time by replying STOP.</li>
            <li>Depending on where you live, you may have the right to ask what personal information we hold about you, to correct it, or to delete it. Email us and we will respond within 30 days. If the information is PHI that a Customer controls, we will pass your request to that Customer.</li>
            <li>Washington residents: we do not collect or share consumer health data outside our role as a HIPAA business associate, and we do not sell it.</li>
        </ul>

        <h2 id="patients">10. If you are a resident, patient or family member</h2>
        <p>Your care home, agency or provider controls your health records in KassCare. To see a copy, correct something, or ask who has seen your records, please contact them first; they will work with us if needed. Their own Notice of Privacy Practices explains your HIPAA rights.</p>

        <h2 id="children">11. Children</h2>
        <p>KassCare accounts are for adults. Records about a minor may be entered by a Customer who is responsible for that care, under the same protections.</p>

        <h2 id="changes">12. Changes to this policy</h2>
        <p>We will post any update here with a new date. If a change is important, we will also tell account owners in the app or by email before it takes effect.</p>

        <h2 id="contact">13. Contact us</h2>
        <p>{{ config('legal.company') }} (KassCare)<br>{{ config('legal.address') }}<br>
            Email: <a href="mailto:{{ config('legal.privacy_email') }}">{{ config('legal.privacy_email') }}</a><br>Phone: {{ config('legal.phone') }}</p>
    </article>
</div>
@endsection
