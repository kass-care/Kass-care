{{-- The KassCare Business Associate Agreement. Shared by the public page and the in-app signing page. --}}
<p class="eyebrow">HIPAA agreement</p>
<h1>Business Associate Agreement</h1>
<div class="meta">
    <span>Version {{ config('legal.baa.version') }}</span>
    <span>Effective {{ config('legal.baa.effective') }}</span>
    <span>{{ config('legal.company') }}</span>
</div>

<p class="lead">This agreement explains how KassCare protects the health information that care homes, home care agencies and providers put into KassCare, as the HIPAA law requires.</p>

<div class="plain"><b>In plain words:</b> you (the care home, agency or provider) are responsible for your patients' health information. When you use KassCare, we hold that information for you. HIPAA says we must sign a promise to protect it, use it only to run KassCare for you, and tell you fast if anything goes wrong. This is that promise.</div>

<h2 id="parties">1. Who this agreement is between</h2>
<p>This Business Associate Agreement ("Agreement") is between <b>{{ config('legal.company') }}</b>, which operates KassCare, at {{ config('legal.address') }} ("KassCare", "Business Associate", "we" or "us"), and the organization or individual health care provider that opens or uses a KassCare account to store, create, receive or send protected health information ("Customer", "Covered Entity" or "you").</p>
<p>It applies when you are a covered entity under HIPAA, or a business associate of a covered entity (in which case KassCare acts as your subcontractor and this Agreement applies in the same way). It forms part of the KassCare <a href="{{ route('terms') }}">Terms &amp; Conditions</a>. If the two ever conflict about protected health information, this Agreement controls.</p>

<h2 id="definitions">2. Words used in this agreement</h2>
<p>Words in this Agreement such as <i>Breach, Designated Record Set, Disclosure, Electronic Protected Health Information, Individual, Minimum Necessary, Protected Health Information ("PHI"), Required by Law, Secretary, Security Incident, Subcontractor, Unsecured PHI</i> and <i>Use</i> have the meanings given in the HIPAA Privacy, Security, Breach Notification and Enforcement Rules at 45 C.F.R. Parts 160 and 164 (the "HIPAA Rules"). "PHI" here means only the PHI that KassCare creates, receives, maintains or transmits for you.</p>

<h2 id="obligations">3. What KassCare promises</h2>
<p>KassCare will:</p>
<ol type="a">
    <li><b>Use and disclose PHI only as this Agreement allows</b> or as Required by Law.</li>
    <li><b>Protect electronic PHI</b> with administrative, physical and technical safeguards that comply with Subpart C of 45 C.F.R. Part 164 (the Security Rule), including encryption of data in transit, encryption of sensitive fields at rest, unique user accounts, two-step sign-in, automatic sign-out after inactivity, role-based access, audit logs of patient record access, and encrypted backups.</li>
    <li><b>Report to you</b> any Use or Disclosure of PHI not allowed by this Agreement that we become aware of, including any Breach of Unsecured PHI as 45 C.F.R. § 164.410 requires, and any Security Incident we become aware of (see section 5).</li>
    <li><b>Bind our subcontractors.</b> Under 45 C.F.R. §§ 164.502(e)(1)(ii) and 164.308(b)(2), make sure every subcontractor that creates, receives, maintains or transmits PHI for us (for example, hosting, database, email, and claims clearinghouse vendors) agrees in writing to the same restrictions, conditions and requirements that apply to us.</li>
    <li><b>Give access.</b> Within 15 days of your request, make PHI in a Designated Record Set available to you so you can meet your duties under 45 C.F.R. § 164.524. Most of this you can already do yourself by viewing, printing or exporting records in KassCare.</li>
    <li><b>Make amendments</b> to PHI in a Designated Record Set that you direct or agree to under 45 C.F.R. § 164.526, within 15 days of your request.</li>
    <li><b>Keep an accounting of disclosures</b> and provide it to you within 15 days of your request, so you can meet your duties under 45 C.F.R. § 164.528.</li>
    <li><b>Follow the Privacy Rule</b> (Subpart E of 45 C.F.R. Part 164) when we carry out any of your obligations under it.</li>
    <li><b>Open our books to the government.</b> Make our internal practices, books and records available to the Secretary of Health and Human Services for the purpose of determining compliance with the HIPAA Rules.</li>
    <li><b>Use the minimum necessary</b> PHI to do the job, consistent with your minimum necessary policies.</li>
    <li><b>Never sell PHI</b> and never use PHI for marketing.</li>
    <li><b>Train our people.</b> Make sure our staff with access to PHI are trained on these duties and bound by confidentiality.</li>
</ol>
<div class="plain"><b>In plain words:</b> we lock the data down, only use it to run KassCare for you, make sure every company we use signs the same promise, help you when a patient asks for their records, and never sell anything.</div>

<h2 id="uses">4. How KassCare may use and disclose PHI</h2>
<ol type="a">
    <li><b>To provide KassCare to you</b>: storing and displaying records, scheduling, visit and care documentation, medication records, messaging, alerts, reports, family portal access you set up, and preparing and sending claims and eligibility checks to clearinghouses and payers when you ask us to.</li>
    <li><b>As Required by Law.</b></li>
    <li><b>For our proper management and administration</b> or to carry out our legal responsibilities, as allowed by 45 C.F.R. § 164.504(e)(4). We may disclose PHI for these purposes only if Required by Law, or if we first get reasonable assurances in writing that the recipient will keep it confidential, use it only for the purpose it was given, and tell us of any breach of its confidentiality.</li>
    <li><b>To de-identify PHI</b> in line with 45 C.F.R. § 164.514(a)-(c), only to operate, secure and improve KassCare. De-identified information is no longer PHI.</li>
</ol>
<p>KassCare will not use or disclose PHI in any way that would break Subpart E of 45 C.F.R. Part 164 if you did it yourself, except as allowed in (c) and (d).</p>

<h2 id="breach">5. If something goes wrong: incidents and breaches</h2>
<ol type="a">
    <li><b>Breach of Unsecured PHI.</b> We will notify you without unreasonable delay and in no case later than <b>30 calendar days</b> after we discover it. The notice will include, as far as we know them: who was affected, what happened and when, what kinds of information were involved, what we are doing about it, and what you or the affected people can do. We will send more details as we learn them, and help you meet your own notice duties under 45 C.F.R. §§ 164.404–164.408.</li>
    <li><b>Other Security Incidents.</b> We will report successful Security Incidents to you without unreasonable delay. This section is notice, now and ongoing, of "unsuccessful" Security Incidents that happen all the time on the internet and do not lead to unauthorized access, Use or Disclosure of PHI (such as pings, port scans, blocked sign-in attempts and denial-of-service attempts); no further report of these is needed.</li>
    <li><b>Reducing harm.</b> We will take reasonable steps to reduce any harmful effect we know of from a Use or Disclosure of PHI that breaks this Agreement.</li>
</ol>
<div class="plain"><b>In plain words:</b> if your patients' information is ever exposed, we tell you quickly (within 30 days at the latest, usually much sooner), explain what happened, and help you notify anyone you need to.</div>

<h2 id="customer">6. What you promise</h2>
<ol type="a">
    <li>Tell us about any limit in your notice of privacy practices, any change or withdrawal of a patient's permission, and any restriction you agreed to under 45 C.F.R. § 164.522, if it affects what we may do with PHI.</li>
    <li>Not ask us to use or disclose PHI in a way the HIPAA Rules would not allow you to.</li>
    <li>Get any patient permissions you need before putting PHI into KassCare or asking us to share it (for example, before you give a family member portal access).</li>
    <li>Give KassCare accounts only to your workforce members and others you have authorized, keep their access appropriate to their job, and remove access promptly when someone leaves.</li>
    <li>Keep your own sign-in details safe, and tell us right away if you think an account has been misused.</li>
</ol>

<h2 id="term">7. How long this lasts, and ending it</h2>
<ol type="a">
    <li><b>Term.</b> This Agreement starts when you accept it (or first put PHI into KassCare, if earlier) and lasts as long as KassCare holds PHI for you.</li>
    <li><b>Ending for breach.</b> If either side learns that the other has materially broken this Agreement, it may give written notice and 30 days to fix it. If it is not fixed, the other side may end this Agreement and the KassCare services that involve PHI.</li>
    <li><b>Your data when it ends.</b> When this Agreement ends, you may export your records for 30 days. After that, we will return or destroy all PHI we still hold for you, including copies held by our subcontractors, and keep no copies. Encrypted backups are deleted on their normal schedule (no more than 90 days). If returning or destroying some PHI is not feasible (for example, where the law requires us to keep it), this Agreement continues to protect it, and we will use it only for the reason it could not be destroyed.</li>
</ol>

<h2 id="general">8. General</h2>
<ol type="a">
    <li><b>Law changes.</b> The parties will amend this Agreement as needed to keep up with changes in the HIPAA Rules. KassCare may publish an updated version; we will ask you to accept it in the app, and any part required by law applies from the date the law requires.</li>
    <li><b>Meaning.</b> Any unclear wording will be read in the way that best complies with the HIPAA Rules. A reference to a section of the HIPAA Rules means that section as in effect or as amended.</li>
    <li><b>Survival.</b> Section 7(c) and our duty to protect PHI continue after this Agreement ends.</li>
    <li><b>No third-party rights.</b> Nothing in this Agreement gives any right to anyone other than you and KassCare.</li>
    <li><b>Governing law.</b> The laws of the State of {{ config('legal.state') }} and applicable federal law govern this Agreement.</li>
    <li><b>Electronic signature.</b> You may accept this Agreement electronically. KassCare keeps a record of who accepted it, their title, the organization, the date and time, and the version accepted.</li>
    <li><b>Notices.</b> Notices to KassCare go to {{ config('legal.company') }}, {{ config('legal.address') }}, <a href="mailto:{{ config('legal.email') }}">{{ config('legal.email') }}</a>, {{ config('legal.phone') }}. Notices to you go to the email address on your KassCare account.</li>
</ol>
