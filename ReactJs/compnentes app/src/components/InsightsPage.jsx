import responsiveLayout from '../assets/insight-responsive.svg'
import databaseChoices from '../assets/insight-database.svg'
import codeHabits from '../assets/insight-code-habits.svg'
import formValidation from '../assets/insight-forms.svg'

const posts = [
  {
    date: '12 JUN 2026',
    read: '4 min read',
    category: 'Frontend',
    title: 'Building a cleaner responsive layout',
    text: 'A reliable layout starts with the content and the smallest screen. Once the hierarchy is clear, flexible grids and carefully chosen breakpoints can scale it up without fighting the design.',
    points: ['Start with content order', 'Use flexible widths and spacing', 'Check navigation and controls on mobile'],
    takeaway: 'Design the narrow layout first, then add space where larger screens need it.',
    image: responsiveLayout,
    imageAlt: 'Responsive web layout shown across desktop, tablet, and phone screens',
  },
  {
    date: '28 MAY 2026',
    read: '5 min read',
    category: 'Databases',
    title: 'When to use MySQL instead of SQLite',
    text: 'Both databases can store structured information, but they suit different needs. SQLite is simple to run locally, while MySQL is a better fit when an application needs a shared server database and concurrent access.',
    points: ['Consider where the app will run', 'Think about concurrent users', 'Keep data relationships organized'],
    takeaway: 'Choose based on how the application will be used, not just which tool is familiar.',
    image: databaseChoices,
    imageAlt: 'Illustration comparing a lightweight SQLite database with a connected database system',
  },
  {
    date: '09 MAY 2026',
    read: '3 min read',
    category: 'Development',
    title: 'Small habits that improve project code',
    text: 'Projects are easier to change when components have clear responsibilities and names describe their purpose. Small, repeatable checks also help catch issues before they spread.',
    points: ['Keep components focused', 'Use descriptive names', 'Run the project checks after changes'],
    takeaway: 'Readable code and short feedback loops make future changes safer.',
    image: codeHabits,
    imageAlt: 'Code editor with tidy lines and a completed checklist',
  },
  {
    date: '22 APR 2026',
    read: '4 min read',
    category: 'User experience',
    title: 'Making forms easier to complete',
    text: 'Forms work best when the next step is obvious. Clear labels, helpful validation messages, and grouping related questions can make a task feel simpler without adding visual noise.',
    points: ['Label fields clearly', 'Explain how to correct invalid input', 'Group related questions together'],
    takeaway: 'Make errors actionable and show them close to the field that needs attention.',
    image: formValidation,
    imageAlt: 'Illustration of a form with clear fields and helpful validation feedback',
  },
]

const topics = ['Responsive design', 'Frontend development', 'Databases', 'Forms & validation', 'Code quality']

function InsightsPage() {
  return (
    <main className="inner-page">
      <section className="page-hero compact section-shell">
        <p className="eyebrow">Notes & insights</p>
        <h1>Ideas from the<br /><span>build process.</span></h1>
        <p>Practical notes on the small decisions behind responsive pages, useful interactions, and maintainable projects.</p>
      </section>
      <section className="insights-overview section-shell">
        <div>
          <p className="eyebrow">Field notes</p>
          <h2>Things I’m learning<br /><span>by building.</span></h2>
        </div>
        <div className="insights-overview-copy">
          <p>These short reads collect ideas I use while working on web interfaces and database-backed applications. Each one ends with a takeaway you can put into practice.</p>
          <div className="insight-topics" aria-label="Topics">
            {topics.map((topic) => <span key={topic}>{topic}</span>)}
          </div>
        </div>
      </section>
      <section className="insights-grid section-shell" aria-label="Articles and development notes">
        {posts.map((post, index) => (
          <article className="insight-card" key={post.title}>
            <div className="insight-art">
              <img src={post.image} alt={post.imageAlt} />
              <span>{String(index + 1).padStart(2, '0')}</span>
            </div>
            <div className="insight-card-content">
              <div className="insight-card-meta">
                <span className="insight-category">{post.category}</span>
                <div className="insight-meta"><span>{post.date}</span><span>{post.read}</span></div>
              </div>
              <h2>{post.title}</h2>
              <p className="insight-summary">{post.text}</p>
              <ul className="insight-points">
                {post.points.map((point) => <li key={point}>{point}</li>)}
              </ul>
              <div className="insight-takeaway">
                <span>Key takeaway</span>
                <p>{post.takeaway}</p>
              </div>
            </div>
          </article>
        ))}
      </section>
    </main>
  )
}

export default InsightsPage
