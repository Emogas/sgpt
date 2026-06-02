const INITIAL_DATA = {
  users: [
    {
      id: 1,
      name: "Admin Sistema",
      email: "admin@imtla.com",
      password: "123",
      role: "admin",
      status: true,
      // Personal
      birthDate: "1980-01-01",
      gender: "M",
      biNumber: "000000000LA000",
      phone: "900000000",
    },
    {
      id: 2,
      name: "Prof. Carlos Silva",
      email: "prof@imtla.com",
      password: "123",
      role: "professor",
      status: true,
      // Personal
      birthDate: "1975-05-20",
      gender: "M",
      biNumber: "000111222LA033",
      phone: "911222333",
      // Professional
      degree: "Mestrado",
      specialty: "Engenharia de Software",
      function: "Professor", // Professor, Orientador
    },
    {
      id: 3,
      name: "João Estudante",
      email: "aluno@imtla.com",
      password: "123",
      role: "estudante",
      status: true,
      // Personal
      birthDate: "2005-03-15",
      gender: "M",
      biNumber: "000333444LA055",
      phone: "922333444",
      // Academic
      matricula: "20230001",
      cursoId: 1,
      turmaId: 1,
      anoLectivo: "2023/2024",
    },
  ],
  courses: [
    {
      id: 1,
      name: "Técnico de Informática",
      area: "Tecnologia",
      duration: "3 Anos",
    },
    {
      id: 2,
      name: "Técnico de Energia e Instalações Elétricas",
      area: "Energia",
      duration: "3 Anos",
    },
  ],
  classes: [
    {
      id: 1,
      code: "INFO-10A",
      courseId: 1,
      anoLectivo: "2023/2024",
      turn: "Manhã",
      room: "Sala 12",
      status: "Activa",
    },
  ],
  groups: [
    {
      id: 1,
      name: "Grupo Alpha",
      projectId: 1,
      courseId: 1,
      anoLectivo: "2023/2024",
      members: [{ studentId: 3, role: "Líder/Programador" }],
    },
  ],
  projects: [
    {
      id: 1,
      title: "Sistema de Gestão Escolar",
      description:
        "Desenvolvimento de uma plataforma web para gestão académica.",
      courseId: 1,
      area: "Desenvolvimento Web",
      type: "Grupo", // Individual / Grupo
      studentId: 3, // Main student ID if individual, or just purely linked via Group
      groupId: 1, // Optional if Group project
      advisorId: 2,
      coordinatorId: 6,
      startDate: "2023-09-01",
      endDate: "2024-06-30",
      status: "Em Execução", // Proposto, Aprovado, Em execução, Concluído, Avaliado
      phases: "Análise, Design, Codificação, Testes",
      scope: "Escopo do projecto...",
      objectives: "Objetivos do projecto...",
      techStack: "HTML, CSS, JS, PHP",
      archived: false,
      docs: {
        proposal: "url/fake/prop",
        reports: [],
        final: "",
      },
      feedback: [], // Comments/Feedback
      tasks: [], // { id, title, status, deadline, assignedTo }
    },
  ],
  notifications: [], // { id, userId, title, message, type, date, read }
  logs: [], // { id, date, user, action, details }
};

// Simple Database Wrapper - MIGRATED TO MYSQL
/**
 * DB WRAPPER - Agora operando apenas para compatibilidade legada
 * Todo o sistema foi migrado para Banco de Dados MySQL no Backend via PDO
 */
const DB = {
  init() {
    console.log("🚀 Sistema operando 100% com Banco de Dados MySQL.");
  },

  reset() {
    console.warn("Reset de banco de dados via Frontend bloqueado.");
  },

  get(table) {
    // Retorna vazio para forçar uso das APIs
    console.warn(
      `Aviso: Chamada legada DB.get('${table}') detectada. Use Utils.fetchData via API.`,
    );
    return [];
  },

  save(table, data) {
    // Não salva mais no localStorage
    console.warn(
      `Aviso: Tentativa de salvamento legado DB.save('${table}') bloqueada. Use Utils.postData via API.`,
    );
  },

  findUser(email, password) {
    console.error(
      "Aviso: Função legada findUser chamada. Use autenticação via PHP Session.",
    );
    return null;
  },
};

// Initialize on load
DB.init();
