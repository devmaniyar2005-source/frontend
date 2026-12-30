import responsiveWeb from '../assets/service-responsive-web.svg'
import backendSystems from '../assets/service-backend.svg'
import interfaceWork from '../assets/service-interface.svg'
import siteImprovements from '../assets/service-improvements.svg'

const services = [
  {
    number: '01',
    title: 'Responsive web development',
    text: 'Build clean, mobile-friendly websites that keep their structure and key actions clear on every screen size.',
    image: responsiveWeb,
    imageAlt: 'Illustration of a website displayed on desktop, tablet, and phone screens',
    tags: ['HTML / CSS', 'JavaScript', 'React', 'Responsive UI'],
    deliverables: ['Landing pages and multi-section websites', 'Responsive layouts and reusable components', 'Consistent typography, spacing, and navigation'],
  },
  {
    number: '02',
    title: 'Backend & database systems',
    text: 'Create practical data-driven applications with clear server-side logic and organized persistent records.',
    image: backendSystems,
    imageAlt: 'Illustration of application data flowing between a form, server, and database',
    tags: ['PHP', 'Python', 'MySQL', 'SQLite'],
    deliverables: ['Create, read, update, and delete workflows', 'Database-backed records and forms', 'Connect application logic to stored data'],
  },
  {
    number: '03',
    title: 'Interactive interface implementation',
    text: 'Turn a page design into usable interactions, from filtering and search to validated forms and browser-side state.',
    image: interfaceWork,
    imageAlt: 'Illustration of an interactive product interface with search, filters, and action buttons',
    tags: ['JavaScript', 'jQuery', 'Tailwind CSS', 'LocalStorage'],
    deliverables: ['Search, filters, and interactive controls', 'Client-side form validation', 'Responsive product and content interfaces'],
  },
  {
    number: '04',
    title: 'Website improvements',
    text: 'Improve an existing site with focused layout fixes, clearer content structure, and more consistent components.',
    image: siteImprovements,
    imageAlt: 'Illustration of a website being refined with layout checks and completed improvements',
    tags: ['UI refinement', 'Responsive fixes', 'Component cleanup'],
    deliverables: ['Fix spacing and layout issues', 'Improve page flow and navigation clarity', 'Refine reusable UI elements'],
  },
]

const process = [
  {
    number: '01',
    title: 'Discover',
    text: 'Talk through the goal, intended users, available content, and the main thing the site or app should help people do.',
    output: 'A clear project scope',
  },
  {
    number: '02',
    title: 'Plan',
    text: 'Break the work into pages and features, outline the user flow, and choose an implementation approach that fits.',
    output: 'A page and feature outline',
  },
  {
    number: '03',
    title: 'Build',
    text: 'Develop the interface and functionality in small pieces, keeping the layout responsive and the progress reviewable.',
    output: 'A working first version',
  },
  {
    number: '04',
    title: 'Review & refine',
    text: 'Try the important flows, check desktop and mobile layouts, address issues, and apply agreed refinements.',
    output: 'A tested, polished result',
  },
]

function ServicesPage() {
  return (
    <main className="inner-page">
      <section className="page-hero section-shell">
        <p className="eyebrow">Services & capabilities</p>
        <h1>From interface to <span>working system.</span></h1>
        <p>I help shape useful web experiences—from responsive pages and interactive UI to practical database-backed applications.</p>
      </section>
      <section className="services-overview section-shell" aria-label="Services offered">
        <div className="services-intro">
          <div>
            <p className="eyebrow">What I can help with</p>
            <h2>Thoughtful details.<br /><span>Useful outcomes.</span></h2>
          </div>
          <p>Each engagement starts with a clear scope. The deliverables below show the kinds of work I can take on with my current frontend, backend, and database skills.</p>
        </div>
        <div className="service-card-grid">
          {services.map((service) => (
            <article className="service-card" key={service.number}>
              <div className="service-visual">
                <img src={service.image} alt={service.imageAlt} />
                <span>{service.number}</span>
              </div>
              <div className="service-card-content">
                <h3>{service.title}</h3>
                <p>{service.text}</p>
                <div className="service-tags" aria-label="Related technologies">
                  {service.tags.map((tag) => <span key={tag}>{tag}</span>)}
                </div>
                <div className="service-deliverables">
                  <h4>Possible deliverables</h4>
                  <ul>
                    {service.deliverables.map((deliverable) => <li key={deliverable}>{deliverable}</li>)}
                  </ul>
                </div>
              </div>
            </article>
          ))}
        </div>
      </section>
      <section className="process-band section-shell">
        <div className="process-heading">
          <div>
            <p className="eyebrow">From first conversation to final check</p>
            <h2>How I work</h2>
          </div>
          <p>We keep the scope clear, share progress in manageable steps, and check the important details before calling the work complete.</p>
        </div>
        <div className="process-grid" aria-label="Project workflow">
          {process.map((step) => (
            <article className="process-step" key={step.number}>
              <span className="process-number">{step.number}</span>
              <h3>{step.title}</h3>
              <p>{step.text}</p>
              <div className="process-output">
                <span>Stage output</span>
                <strong>{step.output}</strong>
              </div>
            </article>
          ))}
        </div>
      </section>
      <section className="services-cta section-shell">
        <div>
          <p className="eyebrow">Have something in mind?</p>
          <h2>Let’s talk about<br /><span>what you want to build.</span></h2>
        </div>
        <a className="button button-dark" href="#/contact">Contact me <span aria-hidden="true">↗</span></a>
      </section>
    </main>
  )
}

export default ServicesPage
