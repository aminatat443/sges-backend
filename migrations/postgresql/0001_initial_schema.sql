-- Initial PostgreSQL schema only; generated from the local SGES schema.
-- No application rows, credentials, or patient data are included.
BEGIN;
--
-- PostgreSQL database dump
--


-- Dumped from database version 19.0 (Ubuntu 19.0-2.pgdg22.04+1)
-- Dumped by pg_dump version 19.0 (Ubuntu 19.0-2.pgdg22.04+1)

SET statement_timeout = 0;
SET lock_timeout = 0;
SET idle_in_transaction_session_timeout = 0;
SET client_encoding = 'UTF8';
SET standard_conforming_strings = on;
SELECT pg_catalog.set_config('search_path', '', false);
SET check_function_bodies = false;
SET xmloption = content;
SET client_min_messages = warning;
SET row_security = off;

--
-- Name: public; Type: SCHEMA; Schema: -; Owner: -
--

-- *not* creating schema, since initdb creates it


--
-- Name: SCHEMA "public"; Type: COMMENT; Schema: -; Owner: -
--

COMMENT ON SCHEMA "public" IS 'standard public schema';


SET default_tablespace = '';


--
-- Name: actes_traitement; Type: TABLE; Schema: public; Owner: -
--

CREATE TABLE "public"."actes_traitement" (
    "id" bigint NOT NULL,
    "traitement_id" bigint NOT NULL,
    "type" "text" NOT NULL,
    "libelle" character varying(200) NOT NULL,
    "details" character varying(255) DEFAULT NULL::character varying,
    "frequence_par_jour" smallint,
    "heure_debut" time without time zone,
    "duree_minutes" smallint,
    "duree_jours" smallint,
    "statut" "text" DEFAULT 'actif'::"text" NOT NULL,
    "created_at" timestamp with time zone DEFAULT CURRENT_TIMESTAMP NOT NULL,
    "updated_at" timestamp with time zone DEFAULT CURRENT_TIMESTAMP NOT NULL,
    "deleted_at" timestamp with time zone
);


--
-- Name: actes_traitement_id_seq; Type: SEQUENCE; Schema: public; Owner: -
--

CREATE SEQUENCE "public"."actes_traitement_id_seq"
    START WITH 1
    INCREMENT BY 1
    NO MINVALUE
    NO MAXVALUE
    CACHE 1;


--
-- Name: actes_traitement_id_seq; Type: SEQUENCE OWNED BY; Schema: public; Owner: -
--

ALTER SEQUENCE "public"."actes_traitement_id_seq" OWNED BY "public"."actes_traitement"."id";


--
-- Name: administrations_traitement; Type: TABLE; Schema: public; Owner: -
--

CREATE TABLE "public"."administrations_traitement" (
    "id" bigint NOT NULL,
    "traitement_id" bigint NOT NULL,
    "acte_id" bigint NOT NULL,
    "administre_par" bigint NOT NULL,
    "statut" "text" DEFAULT 'administre'::"text" NOT NULL,
    "observations" character varying(255) DEFAULT NULL::character varying,
    "created_at" timestamp with time zone DEFAULT CURRENT_TIMESTAMP NOT NULL
);


--
-- Name: administrations_traitement_id_seq; Type: SEQUENCE; Schema: public; Owner: -
--

CREATE SEQUENCE "public"."administrations_traitement_id_seq"
    START WITH 1
    INCREMENT BY 1
    NO MINVALUE
    NO MAXVALUE
    CACHE 1;


--
-- Name: administrations_traitement_id_seq; Type: SEQUENCE OWNED BY; Schema: public; Owner: -
--

ALTER SEQUENCE "public"."administrations_traitement_id_seq" OWNED BY "public"."administrations_traitement"."id";


--
-- Name: allergies; Type: TABLE; Schema: public; Owner: -
--

CREATE TABLE "public"."allergies" (
    "id" bigint NOT NULL,
    "patient_id" bigint NOT NULL,
    "nom_allergene" "text" NOT NULL,
    "categorie" "text" NOT NULL,
    "niveau_gravite" "text" NOT NULL,
    "reaction_observee" "text",
    "date_decouverte" "date",
    "origine_information" character varying(255) DEFAULT NULL::character varying,
    "medecin_declarant_id" bigint,
    "commentaires" "text",
    "statut" "text" DEFAULT 'actif'::"text" NOT NULL,
    "created_at" timestamp with time zone DEFAULT CURRENT_TIMESTAMP NOT NULL,
    "updated_at" timestamp with time zone DEFAULT CURRENT_TIMESTAMP NOT NULL,
    "deleted_at" timestamp with time zone
);


--
-- Name: allergies_id_seq; Type: SEQUENCE; Schema: public; Owner: -
--

CREATE SEQUENCE "public"."allergies_id_seq"
    START WITH 1
    INCREMENT BY 1
    NO MINVALUE
    NO MAXVALUE
    CACHE 1;


--
-- Name: allergies_id_seq; Type: SEQUENCE OWNED BY; Schema: public; Owner: -
--

ALTER SEQUENCE "public"."allergies_id_seq" OWNED BY "public"."allergies"."id";


--
-- Name: antecedents; Type: TABLE; Schema: public; Owner: -
--

CREATE TABLE "public"."antecedents" (
    "id" bigint NOT NULL,
    "patient_id" bigint NOT NULL,
    "consultation_id" bigint,
    "categorie" "text" NOT NULL,
    "libelle" "text" NOT NULL,
    "gravite" "text" NOT NULL,
    "statut" "text" DEFAULT 'actif'::"text" NOT NULL,
    "date_debut" "date",
    "commentaires" "text",
    "created_at" timestamp with time zone DEFAULT CURRENT_TIMESTAMP NOT NULL,
    "updated_at" timestamp with time zone DEFAULT CURRENT_TIMESTAMP NOT NULL,
    "deleted_at" timestamp with time zone
);


--
-- Name: antecedents_id_seq; Type: SEQUENCE; Schema: public; Owner: -
--

CREATE SEQUENCE "public"."antecedents_id_seq"
    START WITH 1
    INCREMENT BY 1
    NO MINVALUE
    NO MAXVALUE
    CACHE 1;


--
-- Name: antecedents_id_seq; Type: SEQUENCE OWNED BY; Schema: public; Owner: -
--

ALTER SEQUENCE "public"."antecedents_id_seq" OWNED BY "public"."antecedents"."id";


--
-- Name: assurances_patient; Type: TABLE; Schema: public; Owner: -
--

CREATE TABLE "public"."assurances_patient" (
    "id" bigint NOT NULL,
    "patient_id" bigint NOT NULL,
    "type_couverture" "text" NOT NULL,
    "compagnie" character varying(150) NOT NULL,
    "numero_assure" character varying(100) NOT NULL,
    "numero_adherent" character varying(100) DEFAULT NULL::character varying,
    "numero_police" character varying(100) DEFAULT NULL::character varying,
    "titulaire" character varying(150) DEFAULT NULL::character varying,
    "date_debut" "date" NOT NULL,
    "date_fin" "date" NOT NULL,
    "statut" "text" DEFAULT 'en_attente_activation'::"text" NOT NULL,
    "pourcentage_couverture" smallint,
    "plafond_annuel" numeric,
    "plafond_restant" numeric,
    "franchise" numeric,
    "conditions_particulieres" "text",
    "commentaires" "text",
    "nom_organisme" character varying(150) DEFAULT NULL::character varying,
    "telephone_organisme" character varying(30) DEFAULT NULL::character varying,
    "email_organisme" character varying(150) DEFAULT NULL::character varying,
    "autorisation_requise" smallint DEFAULT 0 NOT NULL,
    "autorisation_numero" character varying(100) DEFAULT NULL::character varying,
    "autorisation_date" "date",
    "autorisation_validite" "date",
    "autorisation_montant" numeric,
    "principale" smallint DEFAULT 0 NOT NULL,
    "created_at" timestamp with time zone DEFAULT CURRENT_TIMESTAMP NOT NULL,
    "updated_at" timestamp with time zone DEFAULT CURRENT_TIMESTAMP NOT NULL,
    "deleted_at" timestamp with time zone
);


--
-- Name: assurances_patient_id_seq; Type: SEQUENCE; Schema: public; Owner: -
--

CREATE SEQUENCE "public"."assurances_patient_id_seq"
    START WITH 1
    INCREMENT BY 1
    NO MINVALUE
    NO MAXVALUE
    CACHE 1;


--
-- Name: assurances_patient_id_seq; Type: SEQUENCE OWNED BY; Schema: public; Owner: -
--

ALTER SEQUENCE "public"."assurances_patient_id_seq" OWNED BY "public"."assurances_patient"."id";


--
-- Name: cartes_patients; Type: TABLE; Schema: public; Owner: -
--

CREATE TABLE "public"."cartes_patients" (
    "id" bigint NOT NULL,
    "patient_id" bigint NOT NULL,
    "numero_carte" character varying(20) DEFAULT NULL::character varying,
    "version" smallint DEFAULT 1 NOT NULL,
    "qr_code" character varying(255) NOT NULL,
    "type" "text" DEFAULT 'numerique'::"text" NOT NULL,
    "statut" "text" DEFAULT 'active'::"text" NOT NULL,
    "date_emission" "date" NOT NULL,
    "date_expiration" "date",
    "created_at" timestamp with time zone DEFAULT CURRENT_TIMESTAMP NOT NULL,
    "updated_at" timestamp with time zone DEFAULT CURRENT_TIMESTAMP NOT NULL,
    "deleted_at" timestamp with time zone
);


--
-- Name: cartes_patients_id_seq; Type: SEQUENCE; Schema: public; Owner: -
--

CREATE SEQUENCE "public"."cartes_patients_id_seq"
    START WITH 1
    INCREMENT BY 1
    NO MINVALUE
    NO MAXVALUE
    CACHE 1;


--
-- Name: cartes_patients_id_seq; Type: SEQUENCE OWNED BY; Schema: public; Owner: -
--

ALTER SEQUENCE "public"."cartes_patients_id_seq" OWNED BY "public"."cartes_patients"."id";


--
-- Name: chambres; Type: TABLE; Schema: public; Owner: -
--

CREATE TABLE "public"."chambres" (
    "id" bigint NOT NULL,
    "etablissement_id" bigint NOT NULL,
    "service_id" bigint NOT NULL,
    "nom" character varying(100) NOT NULL,
    "type_chambre" "text" DEFAULT 'chambre'::"text" NOT NULL,
    "statut" "text" DEFAULT 'active'::"text" NOT NULL,
    "etage" character varying(30) DEFAULT NULL::character varying,
    "created_at" timestamp with time zone DEFAULT CURRENT_TIMESTAMP NOT NULL,
    "updated_at" timestamp with time zone DEFAULT CURRENT_TIMESTAMP NOT NULL,
    "deleted_at" timestamp with time zone
);


--
-- Name: chambres_id_seq; Type: SEQUENCE; Schema: public; Owner: -
--

CREATE SEQUENCE "public"."chambres_id_seq"
    START WITH 1
    INCREMENT BY 1
    NO MINVALUE
    NO MAXVALUE
    CACHE 1;


--
-- Name: chambres_id_seq; Type: SEQUENCE OWNED BY; Schema: public; Owner: -
--

ALTER SEQUENCE "public"."chambres_id_seq" OWNED BY "public"."chambres"."id";


--
-- Name: consultations; Type: TABLE; Schema: public; Owner: -
--

CREATE TABLE "public"."consultations" (
    "id" bigint NOT NULL,
    "patient_id" bigint NOT NULL,
    "professionnel_id" bigint NOT NULL,
    "interne_id" bigint,
    "rendez_vous_id" bigint,
    "etablissement_id" bigint NOT NULL,
    "type_consultation" "text" NOT NULL,
    "date_consultation" "date" NOT NULL,
    "heure_debut" timestamp with time zone,
    "heure_fin" timestamp with time zone,
    "statut" "text" DEFAULT 'en_cours'::"text" NOT NULL,
    "statut_validation" "text" DEFAULT 'brouillon_interne'::"text" NOT NULL,
    "motif" "text" NOT NULL,
    "histoire_maladie" "text",
    "symptomes" "text",
    "examen_clinique" "text",
    "observations" "text",
    "tension_arterielle" character varying(20) DEFAULT NULL::character varying,
    "frequence_cardiaque" smallint,
    "temperature" numeric,
    "frequence_respiratoire" smallint,
    "saturation_oxygene" smallint,
    "poids" numeric,
    "taille" numeric,
    "imc" numeric,
    "glycemie" numeric,
    "perimetre_cranien" numeric,
    "diagnostic_principal" character varying(255) DEFAULT NULL::character varying,
    "diagnostics_secondaires" "text",
    "certitude_diagnostic" "text",
    "traitement" "text",
    "created_at" timestamp with time zone DEFAULT CURRENT_TIMESTAMP NOT NULL,
    "updated_at" timestamp with time zone DEFAULT CURRENT_TIMESTAMP NOT NULL,
    "deleted_at" timestamp with time zone
);


--
-- Name: consultations_id_seq; Type: SEQUENCE; Schema: public; Owner: -
--

CREATE SEQUENCE "public"."consultations_id_seq"
    START WITH 1
    INCREMENT BY 1
    NO MINVALUE
    NO MAXVALUE
    CACHE 1;


--
-- Name: consultations_id_seq; Type: SEQUENCE OWNED BY; Schema: public; Owner: -
--

ALTER SEQUENCE "public"."consultations_id_seq" OWNED BY "public"."consultations"."id";


--
-- Name: contacts_urgence; Type: TABLE; Schema: public; Owner: -
--

CREATE TABLE "public"."contacts_urgence" (
    "id" bigint NOT NULL,
    "patient_id" bigint NOT NULL,
    "nom" character varying(100) NOT NULL,
    "prenom" character varying(100) NOT NULL,
    "lien_parente" "text" NOT NULL,
    "telephone_principal" character varying(30) NOT NULL,
    "telephone_secondaire" character varying(30) DEFAULT NULL::character varying,
    "whatsapp" character varying(30) DEFAULT NULL::character varying,
    "email" character varying(150) DEFAULT NULL::character varying,
    "adresse" character varying(255) DEFAULT NULL::character varying,
    "profession" character varying(100) DEFAULT NULL::character varying,
    "entreprise" character varying(150) DEFAULT NULL::character varying,
    "langue_parlee" character varying(50) DEFAULT NULL::character varying,
    "commentaires" "text",
    "priorite" smallint DEFAULT 1 NOT NULL,
    "statut" "text" DEFAULT 'actif'::"text" NOT NULL,
    "created_at" timestamp with time zone DEFAULT CURRENT_TIMESTAMP NOT NULL,
    "updated_at" timestamp with time zone DEFAULT CURRENT_TIMESTAMP NOT NULL,
    "deleted_at" timestamp with time zone
);


--
-- Name: contacts_urgence_id_seq; Type: SEQUENCE; Schema: public; Owner: -
--

CREATE SEQUENCE "public"."contacts_urgence_id_seq"
    START WITH 1
    INCREMENT BY 1
    NO MINVALUE
    NO MAXVALUE
    CACHE 1;


--
-- Name: contacts_urgence_id_seq; Type: SEQUENCE OWNED BY; Schema: public; Owner: -
--

ALTER SEQUENCE "public"."contacts_urgence_id_seq" OWNED BY "public"."contacts_urgence"."id";


--
-- Name: demandes_compte; Type: TABLE; Schema: public; Owner: -
--

CREATE TABLE "public"."demandes_compte" (
    "id" bigint NOT NULL,
    "utilisateur_id" bigint NOT NULL,
    "etablissement_id" bigint,
    "champ" character varying(50) NOT NULL,
    "valeur_actuelle" character varying(255) DEFAULT NULL::character varying,
    "valeur_souhaitee" character varying(255) NOT NULL,
    "motif" "text",
    "statut" "text" DEFAULT 'en_attente'::"text" NOT NULL,
    "traite_par" bigint,
    "traite_le" timestamp with time zone,
    "reponse_admin" character varying(255) DEFAULT NULL::character varying,
    "created_at" timestamp with time zone DEFAULT CURRENT_TIMESTAMP NOT NULL,
    "updated_at" timestamp with time zone DEFAULT CURRENT_TIMESTAMP NOT NULL,
    "deleted_at" timestamp with time zone
);


--
-- Name: demandes_compte_id_seq; Type: SEQUENCE; Schema: public; Owner: -
--

CREATE SEQUENCE "public"."demandes_compte_id_seq"
    START WITH 1
    INCREMENT BY 1
    NO MINVALUE
    NO MAXVALUE
    CACHE 1;


--
-- Name: demandes_compte_id_seq; Type: SEQUENCE OWNED BY; Schema: public; Owner: -
--

ALTER SEQUENCE "public"."demandes_compte_id_seq" OWNED BY "public"."demandes_compte"."id";


--
-- Name: demandes_paiement; Type: TABLE; Schema: public; Owner: -
--

CREATE TABLE "public"."demandes_paiement" (
    "id" bigint NOT NULL,
    "code" character varying(40) NOT NULL,
    "etablissement_id" bigint NOT NULL,
    "consultation_id" bigint,
    "patient_id" bigint NOT NULL,
    "caissier_id" bigint NOT NULL,
    "montant" numeric NOT NULL,
    "mode_paiement" "text" NOT NULL,
    "statut" "text" DEFAULT 'en_attente'::"text" NOT NULL,
    "ticket_id" bigint,
    "numero_transaction" character varying(50) DEFAULT NULL::character varying,
    "created_at" timestamp with time zone DEFAULT CURRENT_TIMESTAMP NOT NULL,
    "updated_at" timestamp with time zone DEFAULT CURRENT_TIMESTAMP NOT NULL,
    "deleted_at" timestamp with time zone
);


--
-- Name: demandes_paiement_id_seq; Type: SEQUENCE; Schema: public; Owner: -
--

CREATE SEQUENCE "public"."demandes_paiement_id_seq"
    START WITH 1
    INCREMENT BY 1
    NO MINVALUE
    NO MAXVALUE
    CACHE 1;


--
-- Name: demandes_paiement_id_seq; Type: SEQUENCE OWNED BY; Schema: public; Owner: -
--

ALTER SEQUENCE "public"."demandes_paiement_id_seq" OWNED BY "public"."demandes_paiement"."id";


--
-- Name: disponibilites_ressources; Type: TABLE; Schema: public; Owner: -
--

CREATE TABLE "public"."disponibilites_ressources" (
    "id" bigint NOT NULL,
    "ressource_id" bigint NOT NULL,
    "type" "text" NOT NULL,
    "jour_semaine" smallint,
    "date" "date",
    "heure_debut" time without time zone,
    "heure_fin" time without time zone,
    "created_at" timestamp with time zone DEFAULT CURRENT_TIMESTAMP NOT NULL,
    "updated_at" timestamp with time zone DEFAULT CURRENT_TIMESTAMP NOT NULL,
    "deleted_at" timestamp with time zone
);


--
-- Name: disponibilites_ressources_id_seq; Type: SEQUENCE; Schema: public; Owner: -
--

CREATE SEQUENCE "public"."disponibilites_ressources_id_seq"
    START WITH 1
    INCREMENT BY 1
    NO MINVALUE
    NO MAXVALUE
    CACHE 1;


--
-- Name: disponibilites_ressources_id_seq; Type: SEQUENCE OWNED BY; Schema: public; Owner: -
--

ALTER SEQUENCE "public"."disponibilites_ressources_id_seq" OWNED BY "public"."disponibilites_ressources"."id";


--
-- Name: documents_medicaux; Type: TABLE; Schema: public; Owner: -
--

CREATE TABLE "public"."documents_medicaux" (
    "id" bigint NOT NULL,
    "patient_id" bigint NOT NULL,
    "categorie" "text" NOT NULL,
    "titre" character varying(255) NOT NULL,
    "description" "text",
    "module_origine" character varying(50) DEFAULT 'manuel'::character varying NOT NULL,
    "auteur_id" bigint NOT NULL,
    "etablissement_id" bigint,
    "date_document" "date" NOT NULL,
    "heure" time without time zone,
    "version" smallint DEFAULT 1 NOT NULL,
    "statut" "text" DEFAULT 'actif'::"text" NOT NULL,
    "commentaires" "text",
    "mots_cles" character varying(255) DEFAULT NULL::character varying,
    "niveau_confidentialite" "text" DEFAULT 'restreint'::"text" NOT NULL,
    "nom_fichier_original" character varying(255) NOT NULL,
    "nom_fichier_stockage" character varying(64) NOT NULL,
    "type_mime" character varying(100) NOT NULL,
    "taille_octets" bigint NOT NULL,
    "hash_sha256" character(64) NOT NULL,
    "signature_numerique" character varying(255) DEFAULT NULL::character varying,
    "created_at" timestamp with time zone DEFAULT CURRENT_TIMESTAMP NOT NULL,
    "updated_at" timestamp with time zone DEFAULT CURRENT_TIMESTAMP NOT NULL,
    "deleted_at" timestamp with time zone
);


--
-- Name: documents_medicaux_id_seq; Type: SEQUENCE; Schema: public; Owner: -
--

CREATE SEQUENCE "public"."documents_medicaux_id_seq"
    START WITH 1
    INCREMENT BY 1
    NO MINVALUE
    NO MAXVALUE
    CACHE 1;


--
-- Name: documents_medicaux_id_seq; Type: SEQUENCE OWNED BY; Schema: public; Owner: -
--

ALTER SEQUENCE "public"."documents_medicaux_id_seq" OWNED BY "public"."documents_medicaux"."id";


--
-- Name: dpu_journal_envois; Type: TABLE; Schema: public; Owner: -
--

CREATE TABLE "public"."dpu_journal_envois" (
    "id" bigint NOT NULL,
    "type_ressource" "text" NOT NULL,
    "ressource_id" bigint NOT NULL,
    "patient_id" bigint NOT NULL,
    "envoye_par" bigint,
    "nonce" character varying(64) NOT NULL,
    "code_http" smallint,
    "reference_dpu" character varying(64) DEFAULT NULL::character varying,
    "message" "text",
    "created_at" timestamp with time zone DEFAULT CURRENT_TIMESTAMP NOT NULL
);


--
-- Name: dpu_journal_envois_id_seq; Type: SEQUENCE; Schema: public; Owner: -
--

CREATE SEQUENCE "public"."dpu_journal_envois_id_seq"
    START WITH 1
    INCREMENT BY 1
    NO MINVALUE
    NO MAXVALUE
    CACHE 1;


--
-- Name: dpu_journal_envois_id_seq; Type: SEQUENCE OWNED BY; Schema: public; Owner: -
--

ALTER SEQUENCE "public"."dpu_journal_envois_id_seq" OWNED BY "public"."dpu_journal_envois"."id";


--
-- Name: equipements; Type: TABLE; Schema: public; Owner: -
--

CREATE TABLE "public"."equipements" (
    "id" bigint NOT NULL,
    "etablissement_id" bigint NOT NULL,
    "nom" character varying(150) NOT NULL,
    "code" character varying(60) DEFAULT NULL::character varying,
    "localisation" character varying(150) DEFAULT NULL::character varying,
    "statut" "text" DEFAULT 'operationnel'::"text" NOT NULL,
    "frequence_nettoyage_jours" smallint,
    "dernier_nettoyage_at" timestamp with time zone,
    "prochain_nettoyage_at" timestamp with time zone,
    "created_at" timestamp with time zone DEFAULT CURRENT_TIMESTAMP NOT NULL,
    "updated_at" timestamp with time zone DEFAULT CURRENT_TIMESTAMP NOT NULL,
    "deleted_at" timestamp with time zone
);


--
-- Name: equipements_id_seq; Type: SEQUENCE; Schema: public; Owner: -
--

CREATE SEQUENCE "public"."equipements_id_seq"
    START WITH 1
    INCREMENT BY 1
    NO MINVALUE
    NO MAXVALUE
    CACHE 1;


--
-- Name: equipements_id_seq; Type: SEQUENCE OWNED BY; Schema: public; Owner: -
--

ALTER SEQUENCE "public"."equipements_id_seq" OWNED BY "public"."equipements"."id";


--
-- Name: etablissements; Type: TABLE; Schema: public; Owner: -
--

CREATE TABLE "public"."etablissements" (
    "id" bigint NOT NULL,
    "code_etablissement" character varying(30) NOT NULL,
    "nom" character varying(150) NOT NULL,
    "type_etablissement_id" bigint NOT NULL,
    "region" character varying(100) NOT NULL,
    "departement" character varying(100) NOT NULL,
    "commune" character varying(100) NOT NULL,
    "adresse" character varying(255) NOT NULL,
    "telephone" character varying(30) NOT NULL,
    "email" character varying(150) DEFAULT NULL::character varying,
    "responsable" character varying(150) DEFAULT NULL::character varying,
    "statut" "text" DEFAULT 'actif'::"text" NOT NULL,
    "created_at" timestamp with time zone DEFAULT CURRENT_TIMESTAMP NOT NULL,
    "updated_at" timestamp with time zone DEFAULT CURRENT_TIMESTAMP NOT NULL,
    "deleted_at" timestamp with time zone
);


--
-- Name: etablissements_id_seq; Type: SEQUENCE; Schema: public; Owner: -
--

CREATE SEQUENCE "public"."etablissements_id_seq"
    START WITH 1
    INCREMENT BY 1
    NO MINVALUE
    NO MAXVALUE
    CACHE 1;


--
-- Name: etablissements_id_seq; Type: SEQUENCE OWNED BY; Schema: public; Owner: -
--

ALTER SEQUENCE "public"."etablissements_id_seq" OWNED BY "public"."etablissements"."id";


--
-- Name: examens; Type: TABLE; Schema: public; Owner: -
--

CREATE TABLE "public"."examens" (
    "id" bigint NOT NULL,
    "etablissement_id" bigint NOT NULL,
    "patient_id" bigint NOT NULL,
    "consultation_id" bigint,
    "prescripteur_id" bigint NOT NULL,
    "service_id" bigint,
    "type_examen" "text" NOT NULL,
    "indication" character varying(255) DEFAULT NULL::character varying,
    "precisions" "text",
    "priorite" "text" DEFAULT 'normale'::"text" NOT NULL,
    "statut" "text" DEFAULT 'prescrit'::"text" NOT NULL,
    "date_prescription" timestamp with time zone NOT NULL,
    "date_planifiee" timestamp with time zone,
    "realise_par" bigint,
    "resultat_conclusion" character varying(500) DEFAULT NULL::character varying,
    "resultat_detail" "text",
    "date_resultat" timestamp with time zone,
    "created_at" timestamp with time zone DEFAULT CURRENT_TIMESTAMP NOT NULL,
    "updated_at" timestamp with time zone DEFAULT CURRENT_TIMESTAMP NOT NULL,
    "deleted_at" timestamp with time zone
);


--
-- Name: examens_id_seq; Type: SEQUENCE; Schema: public; Owner: -
--

CREATE SEQUENCE "public"."examens_id_seq"
    START WITH 1
    INCREMENT BY 1
    NO MINVALUE
    NO MAXVALUE
    CACHE 1;


--
-- Name: examens_id_seq; Type: SEQUENCE OWNED BY; Schema: public; Owner: -
--

ALTER SEQUENCE "public"."examens_id_seq" OWNED BY "public"."examens"."id";


--
-- Name: fusions_patients; Type: TABLE; Schema: public; Owner: -
--

CREATE TABLE "public"."fusions_patients" (
    "id" bigint NOT NULL,
    "patient_conserve_id" bigint NOT NULL,
    "patient_fusionne_id" bigint NOT NULL,
    "effectue_par" bigint NOT NULL,
    "motif" "text" NOT NULL,
    "tables_reassignees" "text" NOT NULL,
    "created_at" timestamp with time zone DEFAULT CURRENT_TIMESTAMP NOT NULL
);


--
-- Name: fusions_patients_id_seq; Type: SEQUENCE; Schema: public; Owner: -
--

CREATE SEQUENCE "public"."fusions_patients_id_seq"
    START WITH 1
    INCREMENT BY 1
    NO MINVALUE
    NO MAXVALUE
    CACHE 1;


--
-- Name: fusions_patients_id_seq; Type: SEQUENCE OWNED BY; Schema: public; Owner: -
--

ALTER SEQUENCE "public"."fusions_patients_id_seq" OWNED BY "public"."fusions_patients"."id";


--
-- Name: historique_rendez_vous; Type: TABLE; Schema: public; Owner: -
--

CREATE TABLE "public"."historique_rendez_vous" (
    "id" bigint NOT NULL,
    "rendez_vous_id" bigint NOT NULL,
    "type_evenement" "text" NOT NULL,
    "ancien_statut" "text",
    "nouveau_statut" "text",
    "ancienne_date_rdv" "date",
    "ancienne_heure_rdv" time without time zone,
    "motif_categorie" character varying(50) DEFAULT NULL::character varying,
    "commentaire" "text",
    "utilisateur_id" bigint NOT NULL,
    "created_at" timestamp with time zone DEFAULT CURRENT_TIMESTAMP NOT NULL
);


--
-- Name: historique_rendez_vous_id_seq; Type: SEQUENCE; Schema: public; Owner: -
--

CREATE SEQUENCE "public"."historique_rendez_vous_id_seq"
    START WITH 1
    INCREMENT BY 1
    NO MINVALUE
    NO MAXVALUE
    CACHE 1;


--
-- Name: historique_rendez_vous_id_seq; Type: SEQUENCE OWNED BY; Schema: public; Owner: -
--

ALTER SEQUENCE "public"."historique_rendez_vous_id_seq" OWNED BY "public"."historique_rendez_vous"."id";


--
-- Name: hospitalisations; Type: TABLE; Schema: public; Owner: -
--

CREATE TABLE "public"."hospitalisations" (
    "id" bigint NOT NULL,
    "patient_id" bigint NOT NULL,
    "etablissement_id" bigint NOT NULL,
    "service_id" bigint NOT NULL,
    "lit_id" bigint NOT NULL,
    "medecin_id" bigint NOT NULL,
    "motif" "text" NOT NULL,
    "date_admission" timestamp with time zone NOT NULL,
    "date_sortie_prevue" "date",
    "date_sortie" timestamp with time zone,
    "statut" "text" DEFAULT 'en_cours'::"text" NOT NULL,
    "created_at" timestamp with time zone DEFAULT CURRENT_TIMESTAMP NOT NULL,
    "updated_at" timestamp with time zone DEFAULT CURRENT_TIMESTAMP NOT NULL,
    "deleted_at" timestamp with time zone
);


--
-- Name: hospitalisations_id_seq; Type: SEQUENCE; Schema: public; Owner: -
--

CREATE SEQUENCE "public"."hospitalisations_id_seq"
    START WITH 1
    INCREMENT BY 1
    NO MINVALUE
    NO MAXVALUE
    CACHE 1;


--
-- Name: hospitalisations_id_seq; Type: SEQUENCE OWNED BY; Schema: public; Owner: -
--

ALTER SEQUENCE "public"."hospitalisations_id_seq" OWNED BY "public"."hospitalisations"."id";


--
-- Name: indisponibilites; Type: TABLE; Schema: public; Owner: -
--

CREATE TABLE "public"."indisponibilites" (
    "id" bigint NOT NULL,
    "ressource_id" bigint NOT NULL,
    "date_debut" timestamp with time zone NOT NULL,
    "date_fin" timestamp with time zone NOT NULL,
    "motif" "text" NOT NULL,
    "commentaire" character varying(255) DEFAULT NULL::character varying,
    "created_at" timestamp with time zone DEFAULT CURRENT_TIMESTAMP NOT NULL,
    "updated_at" timestamp with time zone DEFAULT CURRENT_TIMESTAMP NOT NULL,
    "deleted_at" timestamp with time zone
);


--
-- Name: indisponibilites_id_seq; Type: SEQUENCE; Schema: public; Owner: -
--

CREATE SEQUENCE "public"."indisponibilites_id_seq"
    START WITH 1
    INCREMENT BY 1
    NO MINVALUE
    NO MAXVALUE
    CACHE 1;


--
-- Name: indisponibilites_id_seq; Type: SEQUENCE OWNED BY; Schema: public; Owner: -
--

ALTER SEQUENCE "public"."indisponibilites_id_seq" OWNED BY "public"."indisponibilites"."id";


--
-- Name: jetons_rafraichissement; Type: TABLE; Schema: public; Owner: -
--

CREATE TABLE "public"."jetons_rafraichissement" (
    "id" bigint NOT NULL,
    "utilisateur_id" bigint NOT NULL,
    "jeton_hache" character varying(64) NOT NULL,
    "expire_a" timestamp with time zone DEFAULT CURRENT_TIMESTAMP NOT NULL,
    "revoque" smallint DEFAULT 0 NOT NULL,
    "user_agent" character varying(255) DEFAULT NULL::character varying,
    "adresse_ip" character varying(45) DEFAULT NULL::character varying,
    "created_at" timestamp with time zone DEFAULT CURRENT_TIMESTAMP NOT NULL,
    "updated_at" timestamp with time zone DEFAULT CURRENT_TIMESTAMP NOT NULL
);


--
-- Name: jetons_rafraichissement_id_seq; Type: SEQUENCE; Schema: public; Owner: -
--

CREATE SEQUENCE "public"."jetons_rafraichissement_id_seq"
    START WITH 1
    INCREMENT BY 1
    NO MINVALUE
    NO MAXVALUE
    CACHE 1;


--
-- Name: jetons_rafraichissement_id_seq; Type: SEQUENCE OWNED BY; Schema: public; Owner: -
--

ALTER SEQUENCE "public"."jetons_rafraichissement_id_seq" OWNED BY "public"."jetons_rafraichissement"."id";


--
-- Name: journal_acces_dossier; Type: TABLE; Schema: public; Owner: -
--

CREATE TABLE "public"."journal_acces_dossier" (
    "id" bigint NOT NULL,
    "patient_id" bigint NOT NULL,
    "utilisateur_id" bigint NOT NULL,
    "action" "text" NOT NULL,
    "module" character varying(50) DEFAULT NULL::character varying,
    "adresse_ip" character varying(45) DEFAULT NULL::character varying,
    "created_at" timestamp with time zone DEFAULT CURRENT_TIMESTAMP NOT NULL
);


--
-- Name: journal_acces_dossier_id_seq; Type: SEQUENCE; Schema: public; Owner: -
--

CREATE SEQUENCE "public"."journal_acces_dossier_id_seq"
    START WITH 1
    INCREMENT BY 1
    NO MINVALUE
    NO MAXVALUE
    CACHE 1;


--
-- Name: journal_acces_dossier_id_seq; Type: SEQUENCE OWNED BY; Schema: public; Owner: -
--

ALTER SEQUENCE "public"."journal_acces_dossier_id_seq" OWNED BY "public"."journal_acces_dossier"."id";


--
-- Name: journal_envois_notifications; Type: TABLE; Schema: public; Owner: -
--

CREATE TABLE "public"."journal_envois_notifications" (
    "id" bigint NOT NULL,
    "notification_id" bigint NOT NULL,
    "canal" "text" NOT NULL,
    "statut_livraison" "text" NOT NULL,
    "date_envoi" timestamp with time zone DEFAULT CURRENT_TIMESTAMP NOT NULL
);


--
-- Name: journal_envois_notifications_id_seq; Type: SEQUENCE; Schema: public; Owner: -
--

CREATE SEQUENCE "public"."journal_envois_notifications_id_seq"
    START WITH 1
    INCREMENT BY 1
    NO MINVALUE
    NO MAXVALUE
    CACHE 1;


--
-- Name: journal_envois_notifications_id_seq; Type: SEQUENCE OWNED BY; Schema: public; Owner: -
--

ALTER SEQUENCE "public"."journal_envois_notifications_id_seq" OWNED BY "public"."journal_envois_notifications"."id";


--
-- Name: journaux_activites; Type: TABLE; Schema: public; Owner: -
--

CREATE TABLE "public"."journaux_activites" (
    "id" bigint NOT NULL,
    "utilisateur_id" bigint,
    "action" character varying(50) NOT NULL,
    "module" character varying(50) NOT NULL,
    "description" character varying(255) DEFAULT NULL::character varying,
    "adresse_ip" character varying(45) DEFAULT NULL::character varying,
    "created_at" timestamp with time zone DEFAULT CURRENT_TIMESTAMP NOT NULL
);


--
-- Name: journaux_activites_id_seq; Type: SEQUENCE; Schema: public; Owner: -
--

CREATE SEQUENCE "public"."journaux_activites_id_seq"
    START WITH 1
    INCREMENT BY 1
    NO MINVALUE
    NO MAXVALUE
    CACHE 1;


--
-- Name: journaux_activites_id_seq; Type: SEQUENCE OWNED BY; Schema: public; Owner: -
--

ALTER SEQUENCE "public"."journaux_activites_id_seq" OWNED BY "public"."journaux_activites"."id";


--
-- Name: liste_attente; Type: TABLE; Schema: public; Owner: -
--

CREATE TABLE "public"."liste_attente" (
    "id" bigint NOT NULL,
    "patient_id" bigint NOT NULL,
    "etablissement_id" bigint NOT NULL,
    "professionnel_ressource_id" bigint,
    "specialite" character varying(150) DEFAULT NULL::character varying,
    "priorite" "text" DEFAULT 'normale'::"text" NOT NULL,
    "date_inscription" "date" NOT NULL,
    "statut" "text" DEFAULT 'en_attente'::"text" NOT NULL,
    "created_at" timestamp with time zone DEFAULT CURRENT_TIMESTAMP NOT NULL,
    "updated_at" timestamp with time zone DEFAULT CURRENT_TIMESTAMP NOT NULL,
    "deleted_at" timestamp with time zone
);


--
-- Name: liste_attente_id_seq; Type: SEQUENCE; Schema: public; Owner: -
--

CREATE SEQUENCE "public"."liste_attente_id_seq"
    START WITH 1
    INCREMENT BY 1
    NO MINVALUE
    NO MAXVALUE
    CACHE 1;


--
-- Name: liste_attente_id_seq; Type: SEQUENCE OWNED BY; Schema: public; Owner: -
--

ALTER SEQUENCE "public"."liste_attente_id_seq" OWNED BY "public"."liste_attente"."id";


--
-- Name: lits; Type: TABLE; Schema: public; Owner: -
--

CREATE TABLE "public"."lits" (
    "id" bigint NOT NULL,
    "chambre_id" bigint NOT NULL,
    "numero" character varying(50) NOT NULL,
    "statut" "text" DEFAULT 'disponible'::"text" NOT NULL,
    "created_at" timestamp with time zone DEFAULT CURRENT_TIMESTAMP NOT NULL,
    "updated_at" timestamp with time zone DEFAULT CURRENT_TIMESTAMP NOT NULL,
    "deleted_at" timestamp with time zone
);


--
-- Name: lits_id_seq; Type: SEQUENCE; Schema: public; Owner: -
--

CREATE SEQUENCE "public"."lits_id_seq"
    START WITH 1
    INCREMENT BY 1
    NO MINVALUE
    NO MAXVALUE
    CACHE 1;


--
-- Name: lits_id_seq; Type: SEQUENCE OWNED BY; Schema: public; Owner: -
--

ALTER SEQUENCE "public"."lits_id_seq" OWNED BY "public"."lits"."id";


--
-- Name: matrice_rbac; Type: TABLE; Schema: public; Owner: -
--

CREATE TABLE "public"."matrice_rbac" (
    "id" bigint NOT NULL,
    "role_id" bigint NOT NULL,
    "module" character varying(50) NOT NULL,
    "action" character varying(50) NOT NULL,
    "autorise" smallint DEFAULT 1 NOT NULL,
    "created_at" timestamp with time zone DEFAULT CURRENT_TIMESTAMP NOT NULL,
    "updated_at" timestamp with time zone DEFAULT CURRENT_TIMESTAMP NOT NULL,
    "deleted_at" timestamp with time zone
);


--
-- Name: matrice_rbac_id_seq; Type: SEQUENCE; Schema: public; Owner: -
--

CREATE SEQUENCE "public"."matrice_rbac_id_seq"
    START WITH 1
    INCREMENT BY 1
    NO MINVALUE
    NO MAXVALUE
    CACHE 1;


--
-- Name: matrice_rbac_id_seq; Type: SEQUENCE OWNED BY; Schema: public; Owner: -
--

ALTER SEQUENCE "public"."matrice_rbac_id_seq" OWNED BY "public"."matrice_rbac"."id";


--
-- Name: medicaments_ordonnance; Type: TABLE; Schema: public; Owner: -
--

CREATE TABLE "public"."medicaments_ordonnance" (
    "id" bigint NOT NULL,
    "ordonnance_id" bigint NOT NULL,
    "referentiel_medicament_id" bigint NOT NULL,
    "dosage" character varying(100) NOT NULL,
    "forme_galenique" character varying(100) DEFAULT NULL::character varying,
    "quantite_par_prise" numeric NOT NULL,
    "prises_par_jour" smallint NOT NULL,
    "moment_prise" character varying(150) DEFAULT NULL::character varying,
    "voie_administration" character varying(100) DEFAULT NULL::character varying,
    "duree_jours" smallint NOT NULL,
    "quantite_totale" numeric NOT NULL,
    "instructions_particulieres" character varying(255) DEFAULT NULL::character varying,
    "substitution_generique" smallint DEFAULT 1 NOT NULL,
    "created_at" timestamp with time zone DEFAULT CURRENT_TIMESTAMP NOT NULL,
    "updated_at" timestamp with time zone DEFAULT CURRENT_TIMESTAMP NOT NULL
);


--
-- Name: medicaments_ordonnance_id_seq; Type: SEQUENCE; Schema: public; Owner: -
--

CREATE SEQUENCE "public"."medicaments_ordonnance_id_seq"
    START WITH 1
    INCREMENT BY 1
    NO MINVALUE
    NO MAXVALUE
    CACHE 1;


--
-- Name: medicaments_ordonnance_id_seq; Type: SEQUENCE OWNED BY; Schema: public; Owner: -
--

ALTER SEQUENCE "public"."medicaments_ordonnance_id_seq" OWNED BY "public"."medicaments_ordonnance"."id";


--
-- Name: migrations; Type: TABLE; Schema: public; Owner: -
--

CREATE TABLE "public"."migrations" (
    "id" bigint NOT NULL,
    "migration" character varying(255) NOT NULL,
    "executed_at" timestamp with time zone DEFAULT CURRENT_TIMESTAMP NOT NULL
);


--
-- Name: migrations_id_seq; Type: SEQUENCE; Schema: public; Owner: -
--

CREATE SEQUENCE "public"."migrations_id_seq"
    START WITH 1
    INCREMENT BY 1
    NO MINVALUE
    NO MAXVALUE
    CACHE 1;


--
-- Name: migrations_id_seq; Type: SEQUENCE OWNED BY; Schema: public; Owner: -
--

ALTER SEQUENCE "public"."migrations_id_seq" OWNED BY "public"."migrations"."id";


--
-- Name: migrations_postgresql; Type: TABLE; Schema: public; Owner: -
--

CREATE TABLE "public"."migrations_postgresql" (
    "id" integer NOT NULL,
    "nom" character varying(255) NOT NULL,
    "appliquee_a" timestamp with time zone DEFAULT CURRENT_TIMESTAMP NOT NULL
);


--
-- Name: migrations_postgresql_id_seq; Type: SEQUENCE; Schema: public; Owner: -
--

CREATE SEQUENCE "public"."migrations_postgresql_id_seq"
    AS integer
    START WITH 1
    INCREMENT BY 1
    NO MINVALUE
    NO MAXVALUE
    CACHE 1;


--
-- Name: migrations_postgresql_id_seq; Type: SEQUENCE OWNED BY; Schema: public; Owner: -
--

ALTER SEQUENCE "public"."migrations_postgresql_id_seq" OWNED BY "public"."migrations_postgresql"."id";


--
-- Name: modeles_notifications; Type: TABLE; Schema: public; Owner: -
--

CREATE TABLE "public"."modeles_notifications" (
    "id" bigint NOT NULL,
    "type_evenement" character varying(50) NOT NULL,
    "canal" "text" NOT NULL,
    "objet" character varying(255) DEFAULT NULL::character varying,
    "contenu_modele" "text" NOT NULL,
    "langue" character varying(5) DEFAULT 'fr'::character varying NOT NULL,
    "created_at" timestamp with time zone DEFAULT CURRENT_TIMESTAMP NOT NULL,
    "updated_at" timestamp with time zone DEFAULT CURRENT_TIMESTAMP NOT NULL,
    "deleted_at" timestamp with time zone
);


--
-- Name: modeles_notifications_id_seq; Type: SEQUENCE; Schema: public; Owner: -
--

CREATE SEQUENCE "public"."modeles_notifications_id_seq"
    START WITH 1
    INCREMENT BY 1
    NO MINVALUE
    NO MAXVALUE
    CACHE 1;


--
-- Name: modeles_notifications_id_seq; Type: SEQUENCE OWNED BY; Schema: public; Owner: -
--

ALTER SEQUENCE "public"."modeles_notifications_id_seq" OWNED BY "public"."modeles_notifications"."id";


--
-- Name: mouvements_stock; Type: TABLE; Schema: public; Owner: -
--

CREATE TABLE "public"."mouvements_stock" (
    "id" bigint NOT NULL,
    "article_id" bigint NOT NULL,
    "etablissement_id" bigint NOT NULL,
    "type" "text" NOT NULL,
    "quantite" bigint NOT NULL,
    "motif" character varying(255) DEFAULT NULL::character varying,
    "utilisateur_id" bigint,
    "created_at" timestamp with time zone DEFAULT CURRENT_TIMESTAMP NOT NULL
);


--
-- Name: mouvements_stock_id_seq; Type: SEQUENCE; Schema: public; Owner: -
--

CREATE SEQUENCE "public"."mouvements_stock_id_seq"
    START WITH 1
    INCREMENT BY 1
    NO MINVALUE
    NO MAXVALUE
    CACHE 1;


--
-- Name: mouvements_stock_id_seq; Type: SEQUENCE OWNED BY; Schema: public; Owner: -
--

ALTER SEQUENCE "public"."mouvements_stock_id_seq" OWNED BY "public"."mouvements_stock"."id";


--
-- Name: nettoyages_equipement; Type: TABLE; Schema: public; Owner: -
--

CREATE TABLE "public"."nettoyages_equipement" (
    "id" bigint NOT NULL,
    "equipement_id" bigint NOT NULL,
    "etablissement_id" bigint NOT NULL,
    "utilisateur_id" bigint,
    "observation" character varying(255) DEFAULT NULL::character varying,
    "created_at" timestamp with time zone DEFAULT CURRENT_TIMESTAMP NOT NULL
);


--
-- Name: nettoyages_equipement_id_seq; Type: SEQUENCE; Schema: public; Owner: -
--

CREATE SEQUENCE "public"."nettoyages_equipement_id_seq"
    START WITH 1
    INCREMENT BY 1
    NO MINVALUE
    NO MAXVALUE
    CACHE 1;


--
-- Name: nettoyages_equipement_id_seq; Type: SEQUENCE OWNED BY; Schema: public; Owner: -
--

ALTER SEQUENCE "public"."nettoyages_equipement_id_seq" OWNED BY "public"."nettoyages_equipement"."id";


--
-- Name: notifications; Type: TABLE; Schema: public; Owner: -
--

CREATE TABLE "public"."notifications" (
    "id" bigint NOT NULL,
    "utilisateur_id" bigint NOT NULL,
    "titre" character varying(255) NOT NULL,
    "message" "text" NOT NULL,
    "type" character varying(50) NOT NULL,
    "lien" character varying(255) DEFAULT NULL::character varying,
    "statut" "text" DEFAULT 'non_lu'::"text" NOT NULL,
    "created_at" timestamp with time zone DEFAULT CURRENT_TIMESTAMP NOT NULL,
    "updated_at" timestamp with time zone DEFAULT CURRENT_TIMESTAMP NOT NULL,
    "deleted_at" timestamp with time zone
);


--
-- Name: notifications_id_seq; Type: SEQUENCE; Schema: public; Owner: -
--

CREATE SEQUENCE "public"."notifications_id_seq"
    START WITH 1
    INCREMENT BY 1
    NO MINVALUE
    NO MAXVALUE
    CACHE 1;


--
-- Name: notifications_id_seq; Type: SEQUENCE OWNED BY; Schema: public; Owner: -
--

ALTER SEQUENCE "public"."notifications_id_seq" OWNED BY "public"."notifications"."id";


--
-- Name: notifications_patients; Type: TABLE; Schema: public; Owner: -
--

CREATE TABLE "public"."notifications_patients" (
    "id" bigint NOT NULL,
    "patient_id" bigint NOT NULL,
    "type" character varying(50) NOT NULL,
    "titre" character varying(255) NOT NULL,
    "message" "text" NOT NULL,
    "lien" character varying(255) DEFAULT NULL::character varying,
    "reference_type" character varying(30) DEFAULT NULL::character varying,
    "reference_id" bigint,
    "canal_email" smallint DEFAULT 0 NOT NULL,
    "statut" "text" DEFAULT 'non_lu'::"text" NOT NULL,
    "created_at" timestamp with time zone DEFAULT CURRENT_TIMESTAMP NOT NULL,
    "updated_at" timestamp with time zone DEFAULT CURRENT_TIMESTAMP NOT NULL,
    "deleted_at" timestamp with time zone
);


--
-- Name: notifications_patients_id_seq; Type: SEQUENCE; Schema: public; Owner: -
--

CREATE SEQUENCE "public"."notifications_patients_id_seq"
    START WITH 1
    INCREMENT BY 1
    NO MINVALUE
    NO MAXVALUE
    CACHE 1;


--
-- Name: notifications_patients_id_seq; Type: SEQUENCE OWNED BY; Schema: public; Owner: -
--

ALTER SEQUENCE "public"."notifications_patients_id_seq" OWNED BY "public"."notifications_patients"."id";


--
-- Name: ordonnances; Type: TABLE; Schema: public; Owner: -
--

CREATE TABLE "public"."ordonnances" (
    "id" bigint NOT NULL,
    "patient_id" bigint NOT NULL,
    "prescripteur_id" bigint NOT NULL,
    "consultation_id" bigint,
    "etablissement_id" bigint NOT NULL,
    "ordonnance_origine_id" bigint,
    "numero_ordonnance" character varying(30) DEFAULT NULL::character varying,
    "type_ordonnance" "text" NOT NULL,
    "date_ordonnance" "date" NOT NULL,
    "duree_validite_jours" smallint DEFAULT 90 NOT NULL,
    "instructions_generales" "text",
    "renouvelable" smallint DEFAULT 0 NOT NULL,
    "nombre_renouvellements_autorises" smallint DEFAULT 0 NOT NULL,
    "renouvellements_effectues" smallint DEFAULT 0 NOT NULL,
    "statut" "text" DEFAULT 'brouillon'::"text" NOT NULL,
    "empreinte_signature" character varying(64) DEFAULT NULL::character varying,
    "signee_le" timestamp with time zone,
    "jeton_verification" "text",
    "motif_annulation" character varying(255) DEFAULT NULL::character varying,
    "created_at" timestamp with time zone DEFAULT CURRENT_TIMESTAMP NOT NULL,
    "updated_at" timestamp with time zone DEFAULT CURRENT_TIMESTAMP NOT NULL,
    "deleted_at" timestamp with time zone
);


--
-- Name: ordonnances_id_seq; Type: SEQUENCE; Schema: public; Owner: -
--

CREATE SEQUENCE "public"."ordonnances_id_seq"
    START WITH 1
    INCREMENT BY 1
    NO MINVALUE
    NO MAXVALUE
    CACHE 1;


--
-- Name: ordonnances_id_seq; Type: SEQUENCE OWNED BY; Schema: public; Owner: -
--

ALTER SEQUENCE "public"."ordonnances_id_seq" OWNED BY "public"."ordonnances"."id";


--
-- Name: passages_urgences; Type: TABLE; Schema: public; Owner: -
--

CREATE TABLE "public"."passages_urgences" (
    "id" bigint NOT NULL,
    "patient_id" bigint NOT NULL,
    "etablissement_id" bigint NOT NULL,
    "motif" "text" NOT NULL,
    "niveau_triage" "text",
    "observations_triage" "text",
    "soins_urgence" "text",
    "triage_par" bigint,
    "medecin_id" bigint,
    "lit_id" bigint,
    "hospitalisation_id" bigint,
    "hospitalisation_demandee_at" timestamp with time zone,
    "statut" "text" DEFAULT 'en_attente_triage'::"text" NOT NULL,
    "heure_arrivee" timestamp with time zone NOT NULL,
    "heure_triage" timestamp with time zone,
    "heure_prise_en_charge" timestamp with time zone,
    "heure_sortie" timestamp with time zone,
    "created_at" timestamp with time zone DEFAULT CURRENT_TIMESTAMP NOT NULL,
    "updated_at" timestamp with time zone DEFAULT CURRENT_TIMESTAMP NOT NULL,
    "deleted_at" timestamp with time zone
);


--
-- Name: passages_urgences_id_seq; Type: SEQUENCE; Schema: public; Owner: -
--

CREATE SEQUENCE "public"."passages_urgences_id_seq"
    START WITH 1
    INCREMENT BY 1
    NO MINVALUE
    NO MAXVALUE
    CACHE 1;


--
-- Name: passages_urgences_id_seq; Type: SEQUENCE OWNED BY; Schema: public; Owner: -
--

ALTER SEQUENCE "public"."passages_urgences_id_seq" OWNED BY "public"."passages_urgences"."id";


--
-- Name: patients; Type: TABLE; Schema: public; Owner: -
--

CREATE TABLE "public"."patients" (
    "id" bigint NOT NULL,
    "etablissement_id" bigint NOT NULL,
    "numero_patient" character varying(20) DEFAULT NULL::character varying,
    "id_national_sante" character varying(32) DEFAULT NULL::character varying,
    "dpu_status" "text" DEFAULT 'pending'::"text" NOT NULL,
    "nom" character varying(100) NOT NULL,
    "prenom" character varying(100) NOT NULL,
    "date_naissance" "date" NOT NULL,
    "sexe" "text" NOT NULL,
    "adresse" character varying(255) DEFAULT NULL::character varying,
    "telephone" character varying(30) DEFAULT NULL::character varying,
    "email" character varying(150) DEFAULT NULL::character varying,
    "mot_de_passe" character varying(255) DEFAULT NULL::character varying,
    "auth_provider" character varying(20) DEFAULT NULL::character varying,
    "google_id" character varying(100) DEFAULT NULL::character varying,
    "compte_actif" smallint DEFAULT 1 NOT NULL,
    "onboarding_vu" smallint DEFAULT 0 NOT NULL,
    "derniere_connexion" timestamp with time zone,
    "groupe_sanguin" "text" DEFAULT 'inconnu'::"text" NOT NULL,
    "allergies" "text",
    "antecedents_medicaux" "text",
    "personne_urgence" character varying(150) DEFAULT NULL::character varying,
    "telephone_urgence" character varying(30) DEFAULT NULL::character varying,
    "statut" "text" DEFAULT 'actif'::"text" NOT NULL,
    "dossier_medical_complet" smallint DEFAULT 0 NOT NULL,
    "confidentiel" smallint DEFAULT 0 NOT NULL,
    "medecin_referent_id" bigint,
    "date_deces" "date",
    "created_at" timestamp with time zone DEFAULT CURRENT_TIMESTAMP NOT NULL,
    "updated_at" timestamp with time zone DEFAULT CURRENT_TIMESTAMP NOT NULL,
    "deleted_at" timestamp with time zone
);


--
-- Name: patients_id_seq; Type: SEQUENCE; Schema: public; Owner: -
--

CREATE SEQUENCE "public"."patients_id_seq"
    START WITH 1
    INCREMENT BY 1
    NO MINVALUE
    NO MAXVALUE
    CACHE 1;


--
-- Name: patients_id_seq; Type: SEQUENCE OWNED BY; Schema: public; Owner: -
--

ALTER SEQUENCE "public"."patients_id_seq" OWNED BY "public"."patients"."id";


--
-- Name: planning_operatoire; Type: TABLE; Schema: public; Owner: -
--

CREATE TABLE "public"."planning_operatoire" (
    "id" bigint NOT NULL,
    "etablissement_id" bigint NOT NULL,
    "service_id" bigint,
    "patient_id" bigint NOT NULL,
    "chirurgien_id" bigint,
    "organisateur_id" bigint,
    "intervention" character varying(255) NOT NULL,
    "salle" character varying(64) DEFAULT NULL::character varying,
    "date_prevue" timestamp with time zone NOT NULL,
    "duree_minutes" smallint,
    "statut" "text" DEFAULT 'planifie'::"text" NOT NULL,
    "statut_validation" "text" DEFAULT 'brouillon_interne'::"text" NOT NULL,
    "compte_rendu" "text",
    "created_at" timestamp with time zone DEFAULT CURRENT_TIMESTAMP NOT NULL,
    "updated_at" timestamp with time zone DEFAULT CURRENT_TIMESTAMP NOT NULL,
    "deleted_at" timestamp with time zone
);


--
-- Name: planning_operatoire_id_seq; Type: SEQUENCE; Schema: public; Owner: -
--

CREATE SEQUENCE "public"."planning_operatoire_id_seq"
    START WITH 1
    INCREMENT BY 1
    NO MINVALUE
    NO MAXVALUE
    CACHE 1;


--
-- Name: planning_operatoire_id_seq; Type: SEQUENCE OWNED BY; Schema: public; Owner: -
--

ALTER SEQUENCE "public"."planning_operatoire_id_seq" OWNED BY "public"."planning_operatoire"."id";


--
-- Name: pre_alertes_urgence; Type: TABLE; Schema: public; Owner: -
--

CREATE TABLE "public"."pre_alertes_urgence" (
    "id" bigint NOT NULL,
    "etablissement_id" bigint NOT NULL,
    "motif" character varying(255) NOT NULL,
    "niveau_triage" "text" DEFAULT 'urgent'::"text" NOT NULL,
    "age_estime" smallint,
    "sexe" "text",
    "moyen_transport" character varying(100) DEFAULT NULL::character varying,
    "eta_minutes" smallint,
    "statut" "text" DEFAULT 'en_route'::"text" NOT NULL,
    "cree_par" bigint,
    "created_at" timestamp with time zone DEFAULT CURRENT_TIMESTAMP NOT NULL,
    "updated_at" timestamp with time zone DEFAULT CURRENT_TIMESTAMP NOT NULL,
    "deleted_at" timestamp with time zone
);


--
-- Name: pre_alertes_urgence_id_seq; Type: SEQUENCE; Schema: public; Owner: -
--

CREATE SEQUENCE "public"."pre_alertes_urgence_id_seq"
    START WITH 1
    INCREMENT BY 1
    NO MINVALUE
    NO MAXVALUE
    CACHE 1;


--
-- Name: pre_alertes_urgence_id_seq; Type: SEQUENCE OWNED BY; Schema: public; Owner: -
--

ALTER SEQUENCE "public"."pre_alertes_urgence_id_seq" OWNED BY "public"."pre_alertes_urgence"."id";


--
-- Name: preferences_notifications; Type: TABLE; Schema: public; Owner: -
--

CREATE TABLE "public"."preferences_notifications" (
    "id" bigint NOT NULL,
    "utilisateur_id" bigint,
    "patient_id" bigint,
    "type_evenement" character varying(50) NOT NULL,
    "canal_active" "text" NOT NULL,
    "created_at" timestamp with time zone DEFAULT CURRENT_TIMESTAMP NOT NULL,
    "updated_at" timestamp with time zone DEFAULT CURRENT_TIMESTAMP NOT NULL,
    "deleted_at" timestamp with time zone
);


--
-- Name: preferences_notifications_id_seq; Type: SEQUENCE; Schema: public; Owner: -
--

CREATE SEQUENCE "public"."preferences_notifications_id_seq"
    START WITH 1
    INCREMENT BY 1
    NO MINVALUE
    NO MAXVALUE
    CACHE 1;


--
-- Name: preferences_notifications_id_seq; Type: SEQUENCE OWNED BY; Schema: public; Owner: -
--

ALTER SEQUENCE "public"."preferences_notifications_id_seq" OWNED BY "public"."preferences_notifications"."id";


--
-- Name: quotas_consultations; Type: TABLE; Schema: public; Owner: -
--

CREATE TABLE "public"."quotas_consultations" (
    "id" bigint NOT NULL,
    "etablissement_id" bigint NOT NULL,
    "service_slug" character varying(80) NOT NULL,
    "service_libelle" character varying(150) NOT NULL,
    "quota_en_ligne" bigint DEFAULT 200 NOT NULL,
    "quota_sur_place" bigint DEFAULT 100 NOT NULL,
    "actif" smallint DEFAULT 1 NOT NULL,
    "created_at" timestamp with time zone DEFAULT CURRENT_TIMESTAMP NOT NULL,
    "updated_at" timestamp with time zone DEFAULT CURRENT_TIMESTAMP NOT NULL,
    "deleted_at" timestamp with time zone
);


--
-- Name: quotas_consultations_id_seq; Type: SEQUENCE; Schema: public; Owner: -
--

CREATE SEQUENCE "public"."quotas_consultations_id_seq"
    START WITH 1
    INCREMENT BY 1
    NO MINVALUE
    NO MAXVALUE
    CACHE 1;


--
-- Name: quotas_consultations_id_seq; Type: SEQUENCE OWNED BY; Schema: public; Owner: -
--

ALTER SEQUENCE "public"."quotas_consultations_id_seq" OWNED BY "public"."quotas_consultations"."id";


--
-- Name: rappels_rendez_vous; Type: TABLE; Schema: public; Owner: -
--

CREATE TABLE "public"."rappels_rendez_vous" (
    "id" bigint NOT NULL,
    "rendez_vous_id" bigint NOT NULL,
    "canal" "text" DEFAULT 'email'::"text" NOT NULL,
    "statut_envoi" "text" NOT NULL,
    "date_envoi" timestamp with time zone DEFAULT CURRENT_TIMESTAMP NOT NULL
);


--
-- Name: rappels_rendez_vous_id_seq; Type: SEQUENCE; Schema: public; Owner: -
--

CREATE SEQUENCE "public"."rappels_rendez_vous_id_seq"
    START WITH 1
    INCREMENT BY 1
    NO MINVALUE
    NO MAXVALUE
    CACHE 1;


--
-- Name: rappels_rendez_vous_id_seq; Type: SEQUENCE OWNED BY; Schema: public; Owner: -
--

ALTER SEQUENCE "public"."rappels_rendez_vous_id_seq" OWNED BY "public"."rappels_rendez_vous"."id";


--
-- Name: referentiel_medicaments; Type: TABLE; Schema: public; Owner: -
--

CREATE TABLE "public"."referentiel_medicaments" (
    "id" bigint NOT NULL,
    "dci" character varying(150) NOT NULL,
    "nom_commercial" character varying(150) DEFAULT NULL::character varying,
    "classe_therapeutique" character varying(150) DEFAULT NULL::character varying,
    "formes_disponibles" character varying(255) DEFAULT NULL::character varying,
    "dosages_disponibles" character varying(255) DEFAULT NULL::character varying,
    "statut_generique" "text" DEFAULT 'generique'::"text" NOT NULL,
    "statut_controle" "text" DEFAULT 'sur_ordonnance'::"text" NOT NULL,
    "contre_indications" "text",
    "interactions_referencees" "text",
    "created_at" timestamp with time zone DEFAULT CURRENT_TIMESTAMP NOT NULL,
    "updated_at" timestamp with time zone DEFAULT CURRENT_TIMESTAMP NOT NULL,
    "deleted_at" timestamp with time zone
);


--
-- Name: referentiel_medicaments_id_seq; Type: SEQUENCE; Schema: public; Owner: -
--

CREATE SEQUENCE "public"."referentiel_medicaments_id_seq"
    START WITH 1
    INCREMENT BY 1
    NO MINVALUE
    NO MAXVALUE
    CACHE 1;


--
-- Name: referentiel_medicaments_id_seq; Type: SEQUENCE OWNED BY; Schema: public; Owner: -
--

ALTER SEQUENCE "public"."referentiel_medicaments_id_seq" OWNED BY "public"."referentiel_medicaments"."id";


--
-- Name: rendez_vous; Type: TABLE; Schema: public; Owner: -
--

CREATE TABLE "public"."rendez_vous" (
    "id" bigint NOT NULL,
    "patient_id" bigint NOT NULL,
    "professionnel_ressource_id" bigint NOT NULL,
    "salle_ressource_id" bigint,
    "etablissement_id" bigint NOT NULL,
    "type_rendez_vous" "text" NOT NULL,
    "date_rdv" "date" NOT NULL,
    "heure_rdv" time without time zone NOT NULL,
    "duree_minutes" smallint DEFAULT 30 NOT NULL,
    "motif" "text" NOT NULL,
    "observations" "text",
    "serie_id" bigint,
    "adresse_visite" character varying(255) DEFAULT NULL::character varying,
    "instructions_acces" character varying(255) DEFAULT NULL::character varying,
    "statut" "text" DEFAULT 'en_attente'::"text" NOT NULL,
    "gratuit" smallint DEFAULT 0 NOT NULL,
    "priorite_salle_attente" "text",
    "heure_arrivee" timestamp with time zone,
    "heure_appel" timestamp with time zone,
    "heure_cloture" timestamp with time zone,
    "created_at" timestamp with time zone DEFAULT CURRENT_TIMESTAMP NOT NULL,
    "updated_at" timestamp with time zone DEFAULT CURRENT_TIMESTAMP NOT NULL,
    "deleted_at" timestamp with time zone
);


--
-- Name: rendez_vous_id_seq; Type: SEQUENCE; Schema: public; Owner: -
--

CREATE SEQUENCE "public"."rendez_vous_id_seq"
    START WITH 1
    INCREMENT BY 1
    NO MINVALUE
    NO MAXVALUE
    CACHE 1;


--
-- Name: rendez_vous_id_seq; Type: SEQUENCE OWNED BY; Schema: public; Owner: -
--

ALTER SEQUENCE "public"."rendez_vous_id_seq" OWNED BY "public"."rendez_vous"."id";


--
-- Name: ressources_planifiables; Type: TABLE; Schema: public; Owner: -
--

CREATE TABLE "public"."ressources_planifiables" (
    "id" bigint NOT NULL,
    "etablissement_id" bigint NOT NULL,
    "type" "text" NOT NULL,
    "reference_id" bigint,
    "nom" character varying(150) NOT NULL,
    "duree_creneau_minutes" smallint,
    "reservable_en_ligne" smallint DEFAULT 0 NOT NULL,
    "tarif_consultation" numeric,
    "statut" "text" DEFAULT 'actif'::"text" NOT NULL,
    "created_at" timestamp with time zone DEFAULT CURRENT_TIMESTAMP NOT NULL,
    "updated_at" timestamp with time zone DEFAULT CURRENT_TIMESTAMP NOT NULL,
    "deleted_at" timestamp with time zone
);


--
-- Name: ressources_planifiables_id_seq; Type: SEQUENCE; Schema: public; Owner: -
--

CREATE SEQUENCE "public"."ressources_planifiables_id_seq"
    START WITH 1
    INCREMENT BY 1
    NO MINVALUE
    NO MAXVALUE
    CACHE 1;


--
-- Name: ressources_planifiables_id_seq; Type: SEQUENCE OWNED BY; Schema: public; Owner: -
--

ALTER SEQUENCE "public"."ressources_planifiables_id_seq" OWNED BY "public"."ressources_planifiables"."id";


--
-- Name: roles; Type: TABLE; Schema: public; Owner: -
--

CREATE TABLE "public"."roles" (
    "id" bigint NOT NULL,
    "nom" character varying(50) NOT NULL,
    "description" character varying(255) DEFAULT NULL::character varying,
    "created_at" timestamp with time zone DEFAULT CURRENT_TIMESTAMP NOT NULL,
    "updated_at" timestamp with time zone DEFAULT CURRENT_TIMESTAMP NOT NULL,
    "deleted_at" timestamp with time zone
);


--
-- Name: roles_id_seq; Type: SEQUENCE; Schema: public; Owner: -
--

CREATE SEQUENCE "public"."roles_id_seq"
    START WITH 1
    INCREMENT BY 1
    NO MINVALUE
    NO MAXVALUE
    CACHE 1;


--
-- Name: roles_id_seq; Type: SEQUENCE OWNED BY; Schema: public; Owner: -
--

ALTER SEQUENCE "public"."roles_id_seq" OWNED BY "public"."roles"."id";


--
-- Name: services; Type: TABLE; Schema: public; Owner: -
--

CREATE TABLE "public"."services" (
    "id" bigint NOT NULL,
    "etablissement_id" bigint NOT NULL,
    "nom" character varying(150) NOT NULL,
    "description" character varying(255) DEFAULT NULL::character varying,
    "statut" "text" DEFAULT 'actif'::"text" NOT NULL,
    "created_at" timestamp with time zone DEFAULT CURRENT_TIMESTAMP NOT NULL,
    "updated_at" timestamp with time zone DEFAULT CURRENT_TIMESTAMP NOT NULL,
    "deleted_at" timestamp with time zone
);


--
-- Name: services_id_seq; Type: SEQUENCE; Schema: public; Owner: -
--

CREATE SEQUENCE "public"."services_id_seq"
    START WITH 1
    INCREMENT BY 1
    NO MINVALUE
    NO MAXVALUE
    CACHE 1;


--
-- Name: services_id_seq; Type: SEQUENCE OWNED BY; Schema: public; Owner: -
--

ALTER SEQUENCE "public"."services_id_seq" OWNED BY "public"."services"."id";


--
-- Name: stock_articles; Type: TABLE; Schema: public; Owner: -
--

CREATE TABLE "public"."stock_articles" (
    "id" bigint NOT NULL,
    "etablissement_id" bigint NOT NULL,
    "categorie" "text" DEFAULT 'consommable'::"text" NOT NULL,
    "nom" character varying(150) NOT NULL,
    "code" character varying(60) DEFAULT NULL::character varying,
    "unite" character varying(30) DEFAULT 'unite'::character varying NOT NULL,
    "quantite" bigint DEFAULT 0 NOT NULL,
    "seuil_alerte" bigint DEFAULT 0 NOT NULL,
    "statut" "text" DEFAULT 'actif'::"text" NOT NULL,
    "created_at" timestamp with time zone DEFAULT CURRENT_TIMESTAMP NOT NULL,
    "updated_at" timestamp with time zone DEFAULT CURRENT_TIMESTAMP NOT NULL,
    "deleted_at" timestamp with time zone
);


--
-- Name: stock_articles_id_seq; Type: SEQUENCE; Schema: public; Owner: -
--

CREATE SEQUENCE "public"."stock_articles_id_seq"
    START WITH 1
    INCREMENT BY 1
    NO MINVALUE
    NO MAXVALUE
    CACHE 1;


--
-- Name: stock_articles_id_seq; Type: SEQUENCE OWNED BY; Schema: public; Owner: -
--

ALTER SEQUENCE "public"."stock_articles_id_seq" OWNED BY "public"."stock_articles"."id";


--
-- Name: tentatives_connexion; Type: TABLE; Schema: public; Owner: -
--

CREATE TABLE "public"."tentatives_connexion" (
    "id" bigint NOT NULL,
    "email" character varying(150) NOT NULL,
    "ip" character varying(45) NOT NULL,
    "reussie" smallint DEFAULT 0 NOT NULL,
    "user_agent" character varying(255) DEFAULT NULL::character varying,
    "created_at" timestamp with time zone DEFAULT CURRENT_TIMESTAMP NOT NULL
);


--
-- Name: tentatives_connexion_id_seq; Type: SEQUENCE; Schema: public; Owner: -
--

CREATE SEQUENCE "public"."tentatives_connexion_id_seq"
    START WITH 1
    INCREMENT BY 1
    NO MINVALUE
    NO MAXVALUE
    CACHE 1;


--
-- Name: tentatives_connexion_id_seq; Type: SEQUENCE OWNED BY; Schema: public; Owner: -
--

ALTER SEQUENCE "public"."tentatives_connexion_id_seq" OWNED BY "public"."tentatives_connexion"."id";


--
-- Name: tickets_admission; Type: TABLE; Schema: public; Owner: -
--

CREATE TABLE "public"."tickets_admission" (
    "id" bigint NOT NULL,
    "etablissement_id" bigint NOT NULL,
    "patient_id" bigint NOT NULL,
    "rendez_vous_id" bigint,
    "consultation_id" bigint,
    "date_admission" "date",
    "service_libelle" character varying(100) DEFAULT NULL::character varying,
    "numero_ticket" character varying(32) NOT NULL,
    "montant" numeric DEFAULT 0.00 NOT NULL,
    "mode_paiement" "text" NOT NULL,
    "numero_transaction" character varying(64) DEFAULT NULL::character varying,
    "code_verification" character varying(32) DEFAULT NULL::character varying,
    "statut" "text" DEFAULT 'paye'::"text" NOT NULL,
    "canal" "text" DEFAULT 'en_ligne'::"text" NOT NULL,
    "encaisse_par" bigint,
    "created_at" timestamp with time zone DEFAULT CURRENT_TIMESTAMP NOT NULL,
    "updated_at" timestamp with time zone DEFAULT CURRENT_TIMESTAMP NOT NULL,
    "deleted_at" timestamp with time zone
);


--
-- Name: tickets_admission_id_seq; Type: SEQUENCE; Schema: public; Owner: -
--

CREATE SEQUENCE "public"."tickets_admission_id_seq"
    START WITH 1
    INCREMENT BY 1
    NO MINVALUE
    NO MAXVALUE
    CACHE 1;


--
-- Name: tickets_admission_id_seq; Type: SEQUENCE OWNED BY; Schema: public; Owner: -
--

ALTER SEQUENCE "public"."tickets_admission_id_seq" OWNED BY "public"."tickets_admission"."id";


--
-- Name: traitements; Type: TABLE; Schema: public; Owner: -
--

CREATE TABLE "public"."traitements" (
    "id" bigint NOT NULL,
    "patient_id" bigint NOT NULL,
    "etablissement_id" bigint NOT NULL,
    "medecin_id" bigint NOT NULL,
    "infirmier_referent_id" bigint,
    "libelle" character varying(200) NOT NULL,
    "observations" "text",
    "date_debut" "date" NOT NULL,
    "date_fin_prevue" "date",
    "date_fin" timestamp with time zone,
    "statut" "text" DEFAULT 'en_attente'::"text" NOT NULL,
    "motif_arret" character varying(255) DEFAULT NULL::character varying,
    "created_at" timestamp with time zone DEFAULT CURRENT_TIMESTAMP NOT NULL,
    "updated_at" timestamp with time zone DEFAULT CURRENT_TIMESTAMP NOT NULL,
    "deleted_at" timestamp with time zone
);


--
-- Name: traitements_id_seq; Type: SEQUENCE; Schema: public; Owner: -
--

CREATE SEQUENCE "public"."traitements_id_seq"
    START WITH 1
    INCREMENT BY 1
    NO MINVALUE
    NO MAXVALUE
    CACHE 1;


--
-- Name: traitements_id_seq; Type: SEQUENCE OWNED BY; Schema: public; Owner: -
--

ALTER SEQUENCE "public"."traitements_id_seq" OWNED BY "public"."traitements"."id";


--
-- Name: transferts_dossiers; Type: TABLE; Schema: public; Owner: -
--

CREATE TABLE "public"."transferts_dossiers" (
    "id" bigint NOT NULL,
    "patient_id" bigint NOT NULL,
    "etablissement_source_id" bigint NOT NULL,
    "etablissement_destinataire_id" bigint NOT NULL,
    "demande_par" bigint NOT NULL,
    "medecin_destinataire_id" bigint,
    "motif" "text" NOT NULL,
    "priorite" "text" DEFAULT 'normale'::"text" NOT NULL,
    "observations" "text",
    "consentement_donne" smallint DEFAULT 0 NOT NULL,
    "consentement_date" "date",
    "statut" "text" DEFAULT 'en_attente'::"text" NOT NULL,
    "motif_refus" "text",
    "date_demande" "date" NOT NULL,
    "date_reponse" "date",
    "repondu_par" bigint,
    "created_at" timestamp with time zone DEFAULT CURRENT_TIMESTAMP NOT NULL,
    "updated_at" timestamp with time zone DEFAULT CURRENT_TIMESTAMP NOT NULL,
    "deleted_at" timestamp with time zone
);


--
-- Name: transferts_dossiers_id_seq; Type: SEQUENCE; Schema: public; Owner: -
--

CREATE SEQUENCE "public"."transferts_dossiers_id_seq"
    START WITH 1
    INCREMENT BY 1
    NO MINVALUE
    NO MAXVALUE
    CACHE 1;


--
-- Name: transferts_dossiers_id_seq; Type: SEQUENCE OWNED BY; Schema: public; Owner: -
--

ALTER SEQUENCE "public"."transferts_dossiers_id_seq" OWNED BY "public"."transferts_dossiers"."id";


--
-- Name: types_etablissement; Type: TABLE; Schema: public; Owner: -
--

CREATE TABLE "public"."types_etablissement" (
    "id" bigint NOT NULL,
    "libelle" character varying(100) NOT NULL,
    "created_at" timestamp with time zone DEFAULT CURRENT_TIMESTAMP NOT NULL,
    "updated_at" timestamp with time zone DEFAULT CURRENT_TIMESTAMP NOT NULL,
    "deleted_at" timestamp with time zone
);


--
-- Name: types_etablissement_id_seq; Type: SEQUENCE; Schema: public; Owner: -
--

CREATE SEQUENCE "public"."types_etablissement_id_seq"
    START WITH 1
    INCREMENT BY 1
    NO MINVALUE
    NO MAXVALUE
    CACHE 1;


--
-- Name: types_etablissement_id_seq; Type: SEQUENCE OWNED BY; Schema: public; Owner: -
--

ALTER SEQUENCE "public"."types_etablissement_id_seq" OWNED BY "public"."types_etablissement"."id";


--
-- Name: utilisateur_services; Type: TABLE; Schema: public; Owner: -
--

CREATE TABLE "public"."utilisateur_services" (
    "id" bigint NOT NULL,
    "utilisateur_id" bigint NOT NULL,
    "service_id" bigint NOT NULL,
    "created_at" timestamp with time zone DEFAULT CURRENT_TIMESTAMP NOT NULL
);


--
-- Name: utilisateur_services_id_seq; Type: SEQUENCE; Schema: public; Owner: -
--

CREATE SEQUENCE "public"."utilisateur_services_id_seq"
    START WITH 1
    INCREMENT BY 1
    NO MINVALUE
    NO MAXVALUE
    CACHE 1;


--
-- Name: utilisateur_services_id_seq; Type: SEQUENCE OWNED BY; Schema: public; Owner: -
--

ALTER SEQUENCE "public"."utilisateur_services_id_seq" OWNED BY "public"."utilisateur_services"."id";


--
-- Name: utilisateurs; Type: TABLE; Schema: public; Owner: -
--

CREATE TABLE "public"."utilisateurs" (
    "id" bigint NOT NULL,
    "etablissement_id" bigint NOT NULL,
    "role_id" bigint NOT NULL,
    "nom" character varying(100) NOT NULL,
    "prenom" character varying(100) NOT NULL,
    "email" character varying(150) NOT NULL,
    "telephone" character varying(30) DEFAULT NULL::character varying,
    "mot_de_passe" character varying(255) NOT NULL,
    "statut" "text" DEFAULT 'actif'::"text" NOT NULL,
    "motif_statut" character varying(255) DEFAULT NULL::character varying,
    "derniere_connexion" timestamp with time zone,
    "secret_2fa" character varying(255) DEFAULT NULL::character varying,
    "deux_fa_active" smallint DEFAULT 0 NOT NULL,
    "created_at" timestamp with time zone DEFAULT CURRENT_TIMESTAMP NOT NULL,
    "updated_at" timestamp with time zone DEFAULT CURRENT_TIMESTAMP NOT NULL,
    "deleted_at" timestamp with time zone
);


--
-- Name: utilisateurs_id_seq; Type: SEQUENCE; Schema: public; Owner: -
--

CREATE SEQUENCE "public"."utilisateurs_id_seq"
    START WITH 1
    INCREMENT BY 1
    NO MINVALUE
    NO MAXVALUE
    CACHE 1;


--
-- Name: utilisateurs_id_seq; Type: SEQUENCE OWNED BY; Schema: public; Owner: -
--

ALTER SEQUENCE "public"."utilisateurs_id_seq" OWNED BY "public"."utilisateurs"."id";


--
-- Name: vaccinations; Type: TABLE; Schema: public; Owner: -
--

CREATE TABLE "public"."vaccinations" (
    "id" bigint NOT NULL,
    "patient_id" bigint NOT NULL,
    "type_vaccination" "text" NOT NULL,
    "vaccin" character varying(150) NOT NULL,
    "dose" character varying(50) NOT NULL,
    "numero_dose" smallint,
    "date_administration" "date" NOT NULL,
    "heure" time without time zone,
    "professionnel_id" bigint NOT NULL,
    "etablissement_id" bigint,
    "numero_lot" character varying(100) NOT NULL,
    "fabricant" character varying(150) DEFAULT NULL::character varying,
    "date_expiration_lot" "date",
    "voie_administration" "text",
    "site_injection" character varying(100) DEFAULT NULL::character varying,
    "observations" "text",
    "effets_secondaires" "text",
    "statut" "text" NOT NULL,
    "created_at" timestamp with time zone DEFAULT CURRENT_TIMESTAMP NOT NULL,
    "updated_at" timestamp with time zone DEFAULT CURRENT_TIMESTAMP NOT NULL,
    "deleted_at" timestamp with time zone
);


--
-- Name: vaccinations_id_seq; Type: SEQUENCE; Schema: public; Owner: -
--

CREATE SEQUENCE "public"."vaccinations_id_seq"
    START WITH 1
    INCREMENT BY 1
    NO MINVALUE
    NO MAXVALUE
    CACHE 1;


--
-- Name: vaccinations_id_seq; Type: SEQUENCE OWNED BY; Schema: public; Owner: -
--

ALTER SEQUENCE "public"."vaccinations_id_seq" OWNED BY "public"."vaccinations"."id";


--
-- Name: versions_consultations; Type: TABLE; Schema: public; Owner: -
--

CREATE TABLE "public"."versions_consultations" (
    "id" bigint NOT NULL,
    "consultation_id" bigint NOT NULL,
    "motif_correction" character varying(255) NOT NULL,
    "contenu_avant" "text" NOT NULL,
    "utilisateur_id" bigint NOT NULL,
    "created_at" timestamp with time zone DEFAULT CURRENT_TIMESTAMP NOT NULL
);


--
-- Name: versions_consultations_id_seq; Type: SEQUENCE; Schema: public; Owner: -
--

CREATE SEQUENCE "public"."versions_consultations_id_seq"
    START WITH 1
    INCREMENT BY 1
    NO MINVALUE
    NO MAXVALUE
    CACHE 1;


--
-- Name: versions_consultations_id_seq; Type: SEQUENCE OWNED BY; Schema: public; Owner: -
--

ALTER SEQUENCE "public"."versions_consultations_id_seq" OWNED BY "public"."versions_consultations"."id";


--
-- Name: actes_traitement id; Type: DEFAULT; Schema: public; Owner: -
--

ALTER TABLE ONLY "public"."actes_traitement" ALTER COLUMN "id" SET DEFAULT "nextval"('"public"."actes_traitement_id_seq"'::"regclass");


--
-- Name: administrations_traitement id; Type: DEFAULT; Schema: public; Owner: -
--

ALTER TABLE ONLY "public"."administrations_traitement" ALTER COLUMN "id" SET DEFAULT "nextval"('"public"."administrations_traitement_id_seq"'::"regclass");


--
-- Name: allergies id; Type: DEFAULT; Schema: public; Owner: -
--

ALTER TABLE ONLY "public"."allergies" ALTER COLUMN "id" SET DEFAULT "nextval"('"public"."allergies_id_seq"'::"regclass");


--
-- Name: antecedents id; Type: DEFAULT; Schema: public; Owner: -
--

ALTER TABLE ONLY "public"."antecedents" ALTER COLUMN "id" SET DEFAULT "nextval"('"public"."antecedents_id_seq"'::"regclass");


--
-- Name: assurances_patient id; Type: DEFAULT; Schema: public; Owner: -
--

ALTER TABLE ONLY "public"."assurances_patient" ALTER COLUMN "id" SET DEFAULT "nextval"('"public"."assurances_patient_id_seq"'::"regclass");


--
-- Name: cartes_patients id; Type: DEFAULT; Schema: public; Owner: -
--

ALTER TABLE ONLY "public"."cartes_patients" ALTER COLUMN "id" SET DEFAULT "nextval"('"public"."cartes_patients_id_seq"'::"regclass");


--
-- Name: chambres id; Type: DEFAULT; Schema: public; Owner: -
--

ALTER TABLE ONLY "public"."chambres" ALTER COLUMN "id" SET DEFAULT "nextval"('"public"."chambres_id_seq"'::"regclass");


--
-- Name: consultations id; Type: DEFAULT; Schema: public; Owner: -
--

ALTER TABLE ONLY "public"."consultations" ALTER COLUMN "id" SET DEFAULT "nextval"('"public"."consultations_id_seq"'::"regclass");


--
-- Name: contacts_urgence id; Type: DEFAULT; Schema: public; Owner: -
--

ALTER TABLE ONLY "public"."contacts_urgence" ALTER COLUMN "id" SET DEFAULT "nextval"('"public"."contacts_urgence_id_seq"'::"regclass");


--
-- Name: demandes_compte id; Type: DEFAULT; Schema: public; Owner: -
--

ALTER TABLE ONLY "public"."demandes_compte" ALTER COLUMN "id" SET DEFAULT "nextval"('"public"."demandes_compte_id_seq"'::"regclass");


--
-- Name: demandes_paiement id; Type: DEFAULT; Schema: public; Owner: -
--

ALTER TABLE ONLY "public"."demandes_paiement" ALTER COLUMN "id" SET DEFAULT "nextval"('"public"."demandes_paiement_id_seq"'::"regclass");


--
-- Name: disponibilites_ressources id; Type: DEFAULT; Schema: public; Owner: -
--

ALTER TABLE ONLY "public"."disponibilites_ressources" ALTER COLUMN "id" SET DEFAULT "nextval"('"public"."disponibilites_ressources_id_seq"'::"regclass");


--
-- Name: documents_medicaux id; Type: DEFAULT; Schema: public; Owner: -
--

ALTER TABLE ONLY "public"."documents_medicaux" ALTER COLUMN "id" SET DEFAULT "nextval"('"public"."documents_medicaux_id_seq"'::"regclass");


--
-- Name: dpu_journal_envois id; Type: DEFAULT; Schema: public; Owner: -
--

ALTER TABLE ONLY "public"."dpu_journal_envois" ALTER COLUMN "id" SET DEFAULT "nextval"('"public"."dpu_journal_envois_id_seq"'::"regclass");


--
-- Name: equipements id; Type: DEFAULT; Schema: public; Owner: -
--

ALTER TABLE ONLY "public"."equipements" ALTER COLUMN "id" SET DEFAULT "nextval"('"public"."equipements_id_seq"'::"regclass");


--
-- Name: etablissements id; Type: DEFAULT; Schema: public; Owner: -
--

ALTER TABLE ONLY "public"."etablissements" ALTER COLUMN "id" SET DEFAULT "nextval"('"public"."etablissements_id_seq"'::"regclass");


--
-- Name: examens id; Type: DEFAULT; Schema: public; Owner: -
--

ALTER TABLE ONLY "public"."examens" ALTER COLUMN "id" SET DEFAULT "nextval"('"public"."examens_id_seq"'::"regclass");


--
-- Name: fusions_patients id; Type: DEFAULT; Schema: public; Owner: -
--

ALTER TABLE ONLY "public"."fusions_patients" ALTER COLUMN "id" SET DEFAULT "nextval"('"public"."fusions_patients_id_seq"'::"regclass");


--
-- Name: historique_rendez_vous id; Type: DEFAULT; Schema: public; Owner: -
--

ALTER TABLE ONLY "public"."historique_rendez_vous" ALTER COLUMN "id" SET DEFAULT "nextval"('"public"."historique_rendez_vous_id_seq"'::"regclass");


--
-- Name: hospitalisations id; Type: DEFAULT; Schema: public; Owner: -
--

ALTER TABLE ONLY "public"."hospitalisations" ALTER COLUMN "id" SET DEFAULT "nextval"('"public"."hospitalisations_id_seq"'::"regclass");


--
-- Name: indisponibilites id; Type: DEFAULT; Schema: public; Owner: -
--

ALTER TABLE ONLY "public"."indisponibilites" ALTER COLUMN "id" SET DEFAULT "nextval"('"public"."indisponibilites_id_seq"'::"regclass");


--
-- Name: jetons_rafraichissement id; Type: DEFAULT; Schema: public; Owner: -
--

ALTER TABLE ONLY "public"."jetons_rafraichissement" ALTER COLUMN "id" SET DEFAULT "nextval"('"public"."jetons_rafraichissement_id_seq"'::"regclass");


--
-- Name: journal_acces_dossier id; Type: DEFAULT; Schema: public; Owner: -
--

ALTER TABLE ONLY "public"."journal_acces_dossier" ALTER COLUMN "id" SET DEFAULT "nextval"('"public"."journal_acces_dossier_id_seq"'::"regclass");


--
-- Name: journal_envois_notifications id; Type: DEFAULT; Schema: public; Owner: -
--

ALTER TABLE ONLY "public"."journal_envois_notifications" ALTER COLUMN "id" SET DEFAULT "nextval"('"public"."journal_envois_notifications_id_seq"'::"regclass");


--
-- Name: journaux_activites id; Type: DEFAULT; Schema: public; Owner: -
--

ALTER TABLE ONLY "public"."journaux_activites" ALTER COLUMN "id" SET DEFAULT "nextval"('"public"."journaux_activites_id_seq"'::"regclass");


--
-- Name: liste_attente id; Type: DEFAULT; Schema: public; Owner: -
--

ALTER TABLE ONLY "public"."liste_attente" ALTER COLUMN "id" SET DEFAULT "nextval"('"public"."liste_attente_id_seq"'::"regclass");


--
-- Name: lits id; Type: DEFAULT; Schema: public; Owner: -
--

ALTER TABLE ONLY "public"."lits" ALTER COLUMN "id" SET DEFAULT "nextval"('"public"."lits_id_seq"'::"regclass");


--
-- Name: matrice_rbac id; Type: DEFAULT; Schema: public; Owner: -
--

ALTER TABLE ONLY "public"."matrice_rbac" ALTER COLUMN "id" SET DEFAULT "nextval"('"public"."matrice_rbac_id_seq"'::"regclass");


--
-- Name: medicaments_ordonnance id; Type: DEFAULT; Schema: public; Owner: -
--

ALTER TABLE ONLY "public"."medicaments_ordonnance" ALTER COLUMN "id" SET DEFAULT "nextval"('"public"."medicaments_ordonnance_id_seq"'::"regclass");


--
-- Name: migrations id; Type: DEFAULT; Schema: public; Owner: -
--

ALTER TABLE ONLY "public"."migrations" ALTER COLUMN "id" SET DEFAULT "nextval"('"public"."migrations_id_seq"'::"regclass");


--
-- Name: migrations_postgresql id; Type: DEFAULT; Schema: public; Owner: -
--

ALTER TABLE ONLY "public"."migrations_postgresql" ALTER COLUMN "id" SET DEFAULT "nextval"('"public"."migrations_postgresql_id_seq"'::"regclass");


--
-- Name: modeles_notifications id; Type: DEFAULT; Schema: public; Owner: -
--

ALTER TABLE ONLY "public"."modeles_notifications" ALTER COLUMN "id" SET DEFAULT "nextval"('"public"."modeles_notifications_id_seq"'::"regclass");


--
-- Name: mouvements_stock id; Type: DEFAULT; Schema: public; Owner: -
--

ALTER TABLE ONLY "public"."mouvements_stock" ALTER COLUMN "id" SET DEFAULT "nextval"('"public"."mouvements_stock_id_seq"'::"regclass");


--
-- Name: nettoyages_equipement id; Type: DEFAULT; Schema: public; Owner: -
--

ALTER TABLE ONLY "public"."nettoyages_equipement" ALTER COLUMN "id" SET DEFAULT "nextval"('"public"."nettoyages_equipement_id_seq"'::"regclass");


--
-- Name: notifications id; Type: DEFAULT; Schema: public; Owner: -
--

ALTER TABLE ONLY "public"."notifications" ALTER COLUMN "id" SET DEFAULT "nextval"('"public"."notifications_id_seq"'::"regclass");


--
-- Name: notifications_patients id; Type: DEFAULT; Schema: public; Owner: -
--

ALTER TABLE ONLY "public"."notifications_patients" ALTER COLUMN "id" SET DEFAULT "nextval"('"public"."notifications_patients_id_seq"'::"regclass");


--
-- Name: ordonnances id; Type: DEFAULT; Schema: public; Owner: -
--

ALTER TABLE ONLY "public"."ordonnances" ALTER COLUMN "id" SET DEFAULT "nextval"('"public"."ordonnances_id_seq"'::"regclass");


--
-- Name: passages_urgences id; Type: DEFAULT; Schema: public; Owner: -
--

ALTER TABLE ONLY "public"."passages_urgences" ALTER COLUMN "id" SET DEFAULT "nextval"('"public"."passages_urgences_id_seq"'::"regclass");


--
-- Name: patients id; Type: DEFAULT; Schema: public; Owner: -
--

ALTER TABLE ONLY "public"."patients" ALTER COLUMN "id" SET DEFAULT "nextval"('"public"."patients_id_seq"'::"regclass");


--
-- Name: planning_operatoire id; Type: DEFAULT; Schema: public; Owner: -
--

ALTER TABLE ONLY "public"."planning_operatoire" ALTER COLUMN "id" SET DEFAULT "nextval"('"public"."planning_operatoire_id_seq"'::"regclass");


--
-- Name: pre_alertes_urgence id; Type: DEFAULT; Schema: public; Owner: -
--

ALTER TABLE ONLY "public"."pre_alertes_urgence" ALTER COLUMN "id" SET DEFAULT "nextval"('"public"."pre_alertes_urgence_id_seq"'::"regclass");


--
-- Name: preferences_notifications id; Type: DEFAULT; Schema: public; Owner: -
--

ALTER TABLE ONLY "public"."preferences_notifications" ALTER COLUMN "id" SET DEFAULT "nextval"('"public"."preferences_notifications_id_seq"'::"regclass");


--
-- Name: quotas_consultations id; Type: DEFAULT; Schema: public; Owner: -
--

ALTER TABLE ONLY "public"."quotas_consultations" ALTER COLUMN "id" SET DEFAULT "nextval"('"public"."quotas_consultations_id_seq"'::"regclass");


--
-- Name: rappels_rendez_vous id; Type: DEFAULT; Schema: public; Owner: -
--

ALTER TABLE ONLY "public"."rappels_rendez_vous" ALTER COLUMN "id" SET DEFAULT "nextval"('"public"."rappels_rendez_vous_id_seq"'::"regclass");


--
-- Name: referentiel_medicaments id; Type: DEFAULT; Schema: public; Owner: -
--

ALTER TABLE ONLY "public"."referentiel_medicaments" ALTER COLUMN "id" SET DEFAULT "nextval"('"public"."referentiel_medicaments_id_seq"'::"regclass");


--
-- Name: rendez_vous id; Type: DEFAULT; Schema: public; Owner: -
--

ALTER TABLE ONLY "public"."rendez_vous" ALTER COLUMN "id" SET DEFAULT "nextval"('"public"."rendez_vous_id_seq"'::"regclass");


--
-- Name: ressources_planifiables id; Type: DEFAULT; Schema: public; Owner: -
--

ALTER TABLE ONLY "public"."ressources_planifiables" ALTER COLUMN "id" SET DEFAULT "nextval"('"public"."ressources_planifiables_id_seq"'::"regclass");


--
-- Name: roles id; Type: DEFAULT; Schema: public; Owner: -
--

ALTER TABLE ONLY "public"."roles" ALTER COLUMN "id" SET DEFAULT "nextval"('"public"."roles_id_seq"'::"regclass");


--
-- Name: services id; Type: DEFAULT; Schema: public; Owner: -
--

ALTER TABLE ONLY "public"."services" ALTER COLUMN "id" SET DEFAULT "nextval"('"public"."services_id_seq"'::"regclass");


--
-- Name: stock_articles id; Type: DEFAULT; Schema: public; Owner: -
--

ALTER TABLE ONLY "public"."stock_articles" ALTER COLUMN "id" SET DEFAULT "nextval"('"public"."stock_articles_id_seq"'::"regclass");


--
-- Name: tentatives_connexion id; Type: DEFAULT; Schema: public; Owner: -
--

ALTER TABLE ONLY "public"."tentatives_connexion" ALTER COLUMN "id" SET DEFAULT "nextval"('"public"."tentatives_connexion_id_seq"'::"regclass");


--
-- Name: tickets_admission id; Type: DEFAULT; Schema: public; Owner: -
--

ALTER TABLE ONLY "public"."tickets_admission" ALTER COLUMN "id" SET DEFAULT "nextval"('"public"."tickets_admission_id_seq"'::"regclass");


--
-- Name: traitements id; Type: DEFAULT; Schema: public; Owner: -
--

ALTER TABLE ONLY "public"."traitements" ALTER COLUMN "id" SET DEFAULT "nextval"('"public"."traitements_id_seq"'::"regclass");


--
-- Name: transferts_dossiers id; Type: DEFAULT; Schema: public; Owner: -
--

ALTER TABLE ONLY "public"."transferts_dossiers" ALTER COLUMN "id" SET DEFAULT "nextval"('"public"."transferts_dossiers_id_seq"'::"regclass");


--
-- Name: types_etablissement id; Type: DEFAULT; Schema: public; Owner: -
--

ALTER TABLE ONLY "public"."types_etablissement" ALTER COLUMN "id" SET DEFAULT "nextval"('"public"."types_etablissement_id_seq"'::"regclass");


--
-- Name: utilisateur_services id; Type: DEFAULT; Schema: public; Owner: -
--

ALTER TABLE ONLY "public"."utilisateur_services" ALTER COLUMN "id" SET DEFAULT "nextval"('"public"."utilisateur_services_id_seq"'::"regclass");


--
-- Name: utilisateurs id; Type: DEFAULT; Schema: public; Owner: -
--

ALTER TABLE ONLY "public"."utilisateurs" ALTER COLUMN "id" SET DEFAULT "nextval"('"public"."utilisateurs_id_seq"'::"regclass");


--
-- Name: vaccinations id; Type: DEFAULT; Schema: public; Owner: -
--

ALTER TABLE ONLY "public"."vaccinations" ALTER COLUMN "id" SET DEFAULT "nextval"('"public"."vaccinations_id_seq"'::"regclass");


--
-- Name: versions_consultations id; Type: DEFAULT; Schema: public; Owner: -
--

ALTER TABLE ONLY "public"."versions_consultations" ALTER COLUMN "id" SET DEFAULT "nextval"('"public"."versions_consultations_id_seq"'::"regclass");


--
-- Name: actes_traitement actes_traitement_pkey; Type: CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY "public"."actes_traitement"
    ADD CONSTRAINT "actes_traitement_pkey" PRIMARY KEY ("id");


--
-- Name: administrations_traitement administrations_traitement_pkey; Type: CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY "public"."administrations_traitement"
    ADD CONSTRAINT "administrations_traitement_pkey" PRIMARY KEY ("id");


--
-- Name: allergies allergies_pkey; Type: CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY "public"."allergies"
    ADD CONSTRAINT "allergies_pkey" PRIMARY KEY ("id");


--
-- Name: antecedents antecedents_pkey; Type: CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY "public"."antecedents"
    ADD CONSTRAINT "antecedents_pkey" PRIMARY KEY ("id");


--
-- Name: assurances_patient assurances_patient_pkey; Type: CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY "public"."assurances_patient"
    ADD CONSTRAINT "assurances_patient_pkey" PRIMARY KEY ("id");


--
-- Name: cartes_patients cartes_patients_pkey; Type: CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY "public"."cartes_patients"
    ADD CONSTRAINT "cartes_patients_pkey" PRIMARY KEY ("id");


--
-- Name: chambres chambres_pkey; Type: CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY "public"."chambres"
    ADD CONSTRAINT "chambres_pkey" PRIMARY KEY ("id");


--
-- Name: consultations consultations_pkey; Type: CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY "public"."consultations"
    ADD CONSTRAINT "consultations_pkey" PRIMARY KEY ("id");


--
-- Name: contacts_urgence contacts_urgence_pkey; Type: CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY "public"."contacts_urgence"
    ADD CONSTRAINT "contacts_urgence_pkey" PRIMARY KEY ("id");


--
-- Name: demandes_compte demandes_compte_pkey; Type: CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY "public"."demandes_compte"
    ADD CONSTRAINT "demandes_compte_pkey" PRIMARY KEY ("id");


--
-- Name: demandes_paiement demandes_paiement_pkey; Type: CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY "public"."demandes_paiement"
    ADD CONSTRAINT "demandes_paiement_pkey" PRIMARY KEY ("id");


--
-- Name: disponibilites_ressources disponibilites_ressources_pkey; Type: CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY "public"."disponibilites_ressources"
    ADD CONSTRAINT "disponibilites_ressources_pkey" PRIMARY KEY ("id");


--
-- Name: documents_medicaux documents_medicaux_pkey; Type: CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY "public"."documents_medicaux"
    ADD CONSTRAINT "documents_medicaux_pkey" PRIMARY KEY ("id");


--
-- Name: dpu_journal_envois dpu_journal_envois_pkey; Type: CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY "public"."dpu_journal_envois"
    ADD CONSTRAINT "dpu_journal_envois_pkey" PRIMARY KEY ("id");


--
-- Name: equipements equipements_pkey; Type: CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY "public"."equipements"
    ADD CONSTRAINT "equipements_pkey" PRIMARY KEY ("id");


--
-- Name: etablissements etablissements_pkey; Type: CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY "public"."etablissements"
    ADD CONSTRAINT "etablissements_pkey" PRIMARY KEY ("id");


--
-- Name: examens examens_pkey; Type: CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY "public"."examens"
    ADD CONSTRAINT "examens_pkey" PRIMARY KEY ("id");


--
-- Name: fusions_patients fusions_patients_pkey; Type: CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY "public"."fusions_patients"
    ADD CONSTRAINT "fusions_patients_pkey" PRIMARY KEY ("id");


--
-- Name: historique_rendez_vous historique_rendez_vous_pkey; Type: CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY "public"."historique_rendez_vous"
    ADD CONSTRAINT "historique_rendez_vous_pkey" PRIMARY KEY ("id");


--
-- Name: hospitalisations hospitalisations_pkey; Type: CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY "public"."hospitalisations"
    ADD CONSTRAINT "hospitalisations_pkey" PRIMARY KEY ("id");


--
-- Name: indisponibilites indisponibilites_pkey; Type: CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY "public"."indisponibilites"
    ADD CONSTRAINT "indisponibilites_pkey" PRIMARY KEY ("id");


--
-- Name: jetons_rafraichissement jetons_rafraichissement_pkey; Type: CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY "public"."jetons_rafraichissement"
    ADD CONSTRAINT "jetons_rafraichissement_pkey" PRIMARY KEY ("id");


--
-- Name: journal_acces_dossier journal_acces_dossier_pkey; Type: CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY "public"."journal_acces_dossier"
    ADD CONSTRAINT "journal_acces_dossier_pkey" PRIMARY KEY ("id");


--
-- Name: journal_envois_notifications journal_envois_notifications_pkey; Type: CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY "public"."journal_envois_notifications"
    ADD CONSTRAINT "journal_envois_notifications_pkey" PRIMARY KEY ("id");


--
-- Name: journaux_activites journaux_activites_pkey; Type: CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY "public"."journaux_activites"
    ADD CONSTRAINT "journaux_activites_pkey" PRIMARY KEY ("id");


--
-- Name: liste_attente liste_attente_pkey; Type: CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY "public"."liste_attente"
    ADD CONSTRAINT "liste_attente_pkey" PRIMARY KEY ("id");


--
-- Name: lits lits_pkey; Type: CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY "public"."lits"
    ADD CONSTRAINT "lits_pkey" PRIMARY KEY ("id");


--
-- Name: matrice_rbac matrice_rbac_pkey; Type: CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY "public"."matrice_rbac"
    ADD CONSTRAINT "matrice_rbac_pkey" PRIMARY KEY ("id");


--
-- Name: medicaments_ordonnance medicaments_ordonnance_pkey; Type: CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY "public"."medicaments_ordonnance"
    ADD CONSTRAINT "medicaments_ordonnance_pkey" PRIMARY KEY ("id");


--
-- Name: migrations migrations_pkey; Type: CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY "public"."migrations"
    ADD CONSTRAINT "migrations_pkey" PRIMARY KEY ("id");


--
-- Name: migrations_postgresql migrations_postgresql_nom_key; Type: CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY "public"."migrations_postgresql"
    ADD CONSTRAINT "migrations_postgresql_nom_key" UNIQUE ("nom");


--
-- Name: migrations_postgresql migrations_postgresql_pkey; Type: CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY "public"."migrations_postgresql"
    ADD CONSTRAINT "migrations_postgresql_pkey" PRIMARY KEY ("id");


--
-- Name: modeles_notifications modeles_notifications_pkey; Type: CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY "public"."modeles_notifications"
    ADD CONSTRAINT "modeles_notifications_pkey" PRIMARY KEY ("id");


--
-- Name: mouvements_stock mouvements_stock_pkey; Type: CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY "public"."mouvements_stock"
    ADD CONSTRAINT "mouvements_stock_pkey" PRIMARY KEY ("id");


--
-- Name: nettoyages_equipement nettoyages_equipement_pkey; Type: CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY "public"."nettoyages_equipement"
    ADD CONSTRAINT "nettoyages_equipement_pkey" PRIMARY KEY ("id");


--
-- Name: notifications_patients notifications_patients_pkey; Type: CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY "public"."notifications_patients"
    ADD CONSTRAINT "notifications_patients_pkey" PRIMARY KEY ("id");


--
-- Name: notifications notifications_pkey; Type: CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY "public"."notifications"
    ADD CONSTRAINT "notifications_pkey" PRIMARY KEY ("id");


--
-- Name: cartes_patients numero_carte; Type: CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY "public"."cartes_patients"
    ADD CONSTRAINT "numero_carte" UNIQUE ("numero_carte");


--
-- Name: ordonnances numero_ordonnance; Type: CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY "public"."ordonnances"
    ADD CONSTRAINT "numero_ordonnance" UNIQUE ("numero_ordonnance");


--
-- Name: ordonnances ordonnances_pkey; Type: CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY "public"."ordonnances"
    ADD CONSTRAINT "ordonnances_pkey" PRIMARY KEY ("id");


--
-- Name: passages_urgences passages_urgences_pkey; Type: CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY "public"."passages_urgences"
    ADD CONSTRAINT "passages_urgences_pkey" PRIMARY KEY ("id");


--
-- Name: patients patients_pkey; Type: CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY "public"."patients"
    ADD CONSTRAINT "patients_pkey" PRIMARY KEY ("id");


--
-- Name: planning_operatoire planning_operatoire_pkey; Type: CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY "public"."planning_operatoire"
    ADD CONSTRAINT "planning_operatoire_pkey" PRIMARY KEY ("id");


--
-- Name: pre_alertes_urgence pre_alertes_urgence_pkey; Type: CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY "public"."pre_alertes_urgence"
    ADD CONSTRAINT "pre_alertes_urgence_pkey" PRIMARY KEY ("id");


--
-- Name: preferences_notifications preferences_notifications_pkey; Type: CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY "public"."preferences_notifications"
    ADD CONSTRAINT "preferences_notifications_pkey" PRIMARY KEY ("id");


--
-- Name: quotas_consultations quotas_consultations_pkey; Type: CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY "public"."quotas_consultations"
    ADD CONSTRAINT "quotas_consultations_pkey" PRIMARY KEY ("id");


--
-- Name: rappels_rendez_vous rappels_rendez_vous_pkey; Type: CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY "public"."rappels_rendez_vous"
    ADD CONSTRAINT "rappels_rendez_vous_pkey" PRIMARY KEY ("id");


--
-- Name: referentiel_medicaments referentiel_medicaments_pkey; Type: CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY "public"."referentiel_medicaments"
    ADD CONSTRAINT "referentiel_medicaments_pkey" PRIMARY KEY ("id");


--
-- Name: rendez_vous rendez_vous_pkey; Type: CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY "public"."rendez_vous"
    ADD CONSTRAINT "rendez_vous_pkey" PRIMARY KEY ("id");


--
-- Name: ressources_planifiables ressources_planifiables_pkey; Type: CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY "public"."ressources_planifiables"
    ADD CONSTRAINT "ressources_planifiables_pkey" PRIMARY KEY ("id");


--
-- Name: roles roles_pkey; Type: CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY "public"."roles"
    ADD CONSTRAINT "roles_pkey" PRIMARY KEY ("id");


--
-- Name: services services_pkey; Type: CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY "public"."services"
    ADD CONSTRAINT "services_pkey" PRIMARY KEY ("id");


--
-- Name: stock_articles stock_articles_pkey; Type: CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY "public"."stock_articles"
    ADD CONSTRAINT "stock_articles_pkey" PRIMARY KEY ("id");


--
-- Name: tentatives_connexion tentatives_connexion_pkey; Type: CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY "public"."tentatives_connexion"
    ADD CONSTRAINT "tentatives_connexion_pkey" PRIMARY KEY ("id");


--
-- Name: tickets_admission tickets_admission_pkey; Type: CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY "public"."tickets_admission"
    ADD CONSTRAINT "tickets_admission_pkey" PRIMARY KEY ("id");


--
-- Name: traitements traitements_pkey; Type: CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY "public"."traitements"
    ADD CONSTRAINT "traitements_pkey" PRIMARY KEY ("id");


--
-- Name: transferts_dossiers transferts_dossiers_pkey; Type: CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY "public"."transferts_dossiers"
    ADD CONSTRAINT "transferts_dossiers_pkey" PRIMARY KEY ("id");


--
-- Name: types_etablissement types_etablissement_pkey; Type: CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY "public"."types_etablissement"
    ADD CONSTRAINT "types_etablissement_pkey" PRIMARY KEY ("id");


--
-- Name: etablissements uk_etablissements_code; Type: CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY "public"."etablissements"
    ADD CONSTRAINT "uk_etablissements_code" UNIQUE ("code_etablissement");


--
-- Name: jetons_rafraichissement uk_jetons_rafraichissement_hache; Type: CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY "public"."jetons_rafraichissement"
    ADD CONSTRAINT "uk_jetons_rafraichissement_hache" UNIQUE ("jeton_hache");


--
-- Name: matrice_rbac uk_matrice_rbac_role_module_action; Type: CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY "public"."matrice_rbac"
    ADD CONSTRAINT "uk_matrice_rbac_role_module_action" UNIQUE ("role_id", "module", "action");


--
-- Name: modeles_notifications uk_modeles_notifications_type_canal_langue; Type: CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY "public"."modeles_notifications"
    ADD CONSTRAINT "uk_modeles_notifications_type_canal_langue" UNIQUE ("type_evenement", "canal", "langue");


--
-- Name: patients uk_patients_numero; Type: CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY "public"."patients"
    ADD CONSTRAINT "uk_patients_numero" UNIQUE ("numero_patient");


--
-- Name: roles uk_roles_nom; Type: CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY "public"."roles"
    ADD CONSTRAINT "uk_roles_nom" UNIQUE ("nom");


--
-- Name: types_etablissement uk_types_etablissement_libelle; Type: CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY "public"."types_etablissement"
    ADD CONSTRAINT "uk_types_etablissement_libelle" UNIQUE ("libelle");


--
-- Name: utilisateurs uk_utilisateurs_email; Type: CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY "public"."utilisateurs"
    ADD CONSTRAINT "uk_utilisateurs_email" UNIQUE ("email");


--
-- Name: demandes_paiement uq_demande_code; Type: CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY "public"."demandes_paiement"
    ADD CONSTRAINT "uq_demande_code" UNIQUE ("code");


--
-- Name: patients uq_patients_id_national; Type: CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY "public"."patients"
    ADD CONSTRAINT "uq_patients_id_national" UNIQUE ("id_national_sante");


--
-- Name: quotas_consultations uq_quota_service; Type: CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY "public"."quotas_consultations"
    ADD CONSTRAINT "uq_quota_service" UNIQUE ("etablissement_id", "service_slug");


--
-- Name: tickets_admission uq_tickets_numero; Type: CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY "public"."tickets_admission"
    ADD CONSTRAINT "uq_tickets_numero" UNIQUE ("numero_ticket");


--
-- Name: utilisateur_services uq_utilisateur_service; Type: CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY "public"."utilisateur_services"
    ADD CONSTRAINT "uq_utilisateur_service" UNIQUE ("utilisateur_id", "service_id");


--
-- Name: utilisateur_services utilisateur_services_pkey; Type: CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY "public"."utilisateur_services"
    ADD CONSTRAINT "utilisateur_services_pkey" PRIMARY KEY ("id");


--
-- Name: utilisateurs utilisateurs_pkey; Type: CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY "public"."utilisateurs"
    ADD CONSTRAINT "utilisateurs_pkey" PRIMARY KEY ("id");


--
-- Name: vaccinations vaccinations_pkey; Type: CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY "public"."vaccinations"
    ADD CONSTRAINT "vaccinations_pkey" PRIMARY KEY ("id");


--
-- Name: versions_consultations versions_consultations_pkey; Type: CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY "public"."versions_consultations"
    ADD CONSTRAINT "versions_consultations_pkey" PRIMARY KEY ("id");


--
-- Name: fk_allergies_medecin; Type: INDEX; Schema: public; Owner: -
--

CREATE INDEX "fk_allergies_medecin" ON "public"."allergies" USING "btree" ("medecin_declarant_id");


--
-- Name: fk_fusions_effectue_par; Type: INDEX; Schema: public; Owner: -
--

CREATE INDEX "fk_fusions_effectue_par" ON "public"."fusions_patients" USING "btree" ("effectue_par");


--
-- Name: fk_po_organisateur; Type: INDEX; Schema: public; Owner: -
--

CREATE INDEX "fk_po_organisateur" ON "public"."planning_operatoire" USING "btree" ("organisateur_id");


--
-- Name: fk_prealerte_user; Type: INDEX; Schema: public; Owner: -
--

CREATE INDEX "fk_prealerte_user" ON "public"."pre_alertes_urgence" USING "btree" ("cree_par");


--
-- Name: fk_tickets_encaisse_par; Type: INDEX; Schema: public; Owner: -
--

CREATE INDEX "fk_tickets_encaisse_par" ON "public"."tickets_admission" USING "btree" ("encaisse_par");


--
-- Name: fk_transferts_demandeur; Type: INDEX; Schema: public; Owner: -
--

CREATE INDEX "fk_transferts_demandeur" ON "public"."transferts_dossiers" USING "btree" ("demande_par");


--
-- Name: fk_transferts_medecin_destinataire; Type: INDEX; Schema: public; Owner: -
--

CREATE INDEX "fk_transferts_medecin_destinataire" ON "public"."transferts_dossiers" USING "btree" ("medecin_destinataire_id");


--
-- Name: fk_transferts_repondant; Type: INDEX; Schema: public; Owner: -
--

CREATE INDEX "fk_transferts_repondant" ON "public"."transferts_dossiers" USING "btree" ("repondu_par");


--
-- Name: idx_actes_traitement; Type: INDEX; Schema: public; Owner: -
--

CREATE INDEX "idx_actes_traitement" ON "public"."actes_traitement" USING "btree" ("traitement_id");


--
-- Name: idx_administrations_acte; Type: INDEX; Schema: public; Owner: -
--

CREATE INDEX "idx_administrations_acte" ON "public"."administrations_traitement" USING "btree" ("acte_id");


--
-- Name: idx_administrations_auteur; Type: INDEX; Schema: public; Owner: -
--

CREATE INDEX "idx_administrations_auteur" ON "public"."administrations_traitement" USING "btree" ("administre_par");


--
-- Name: idx_administrations_date; Type: INDEX; Schema: public; Owner: -
--

CREATE INDEX "idx_administrations_date" ON "public"."administrations_traitement" USING "btree" ("created_at");


--
-- Name: idx_administrations_traitement; Type: INDEX; Schema: public; Owner: -
--

CREATE INDEX "idx_administrations_traitement" ON "public"."administrations_traitement" USING "btree" ("traitement_id");


--
-- Name: idx_allergies_gravite; Type: INDEX; Schema: public; Owner: -
--

CREATE INDEX "idx_allergies_gravite" ON "public"."allergies" USING "btree" ("niveau_gravite");


--
-- Name: idx_allergies_patient; Type: INDEX; Schema: public; Owner: -
--

CREATE INDEX "idx_allergies_patient" ON "public"."allergies" USING "btree" ("patient_id");


--
-- Name: idx_allergies_statut; Type: INDEX; Schema: public; Owner: -
--

CREATE INDEX "idx_allergies_statut" ON "public"."allergies" USING "btree" ("statut");


--
-- Name: idx_antecedents_categorie; Type: INDEX; Schema: public; Owner: -
--

CREATE INDEX "idx_antecedents_categorie" ON "public"."antecedents" USING "btree" ("categorie");


--
-- Name: idx_antecedents_consultation; Type: INDEX; Schema: public; Owner: -
--

CREATE INDEX "idx_antecedents_consultation" ON "public"."antecedents" USING "btree" ("consultation_id");


--
-- Name: idx_antecedents_patient; Type: INDEX; Schema: public; Owner: -
--

CREATE INDEX "idx_antecedents_patient" ON "public"."antecedents" USING "btree" ("patient_id");


--
-- Name: idx_antecedents_statut; Type: INDEX; Schema: public; Owner: -
--

CREATE INDEX "idx_antecedents_statut" ON "public"."antecedents" USING "btree" ("statut");


--
-- Name: idx_assurances_patient; Type: INDEX; Schema: public; Owner: -
--

CREATE INDEX "idx_assurances_patient" ON "public"."assurances_patient" USING "btree" ("patient_id");


--
-- Name: idx_assurances_statut; Type: INDEX; Schema: public; Owner: -
--

CREATE INDEX "idx_assurances_statut" ON "public"."assurances_patient" USING "btree" ("statut");


--
-- Name: idx_cartes_patient; Type: INDEX; Schema: public; Owner: -
--

CREATE INDEX "idx_cartes_patient" ON "public"."cartes_patients" USING "btree" ("patient_id");


--
-- Name: idx_cartes_statut; Type: INDEX; Schema: public; Owner: -
--

CREATE INDEX "idx_cartes_statut" ON "public"."cartes_patients" USING "btree" ("statut");


--
-- Name: idx_chambres_etablissement; Type: INDEX; Schema: public; Owner: -
--

CREATE INDEX "idx_chambres_etablissement" ON "public"."chambres" USING "btree" ("etablissement_id");


--
-- Name: idx_chambres_service; Type: INDEX; Schema: public; Owner: -
--

CREATE INDEX "idx_chambres_service" ON "public"."chambres" USING "btree" ("service_id");


--
-- Name: idx_consultations_date; Type: INDEX; Schema: public; Owner: -
--

CREATE INDEX "idx_consultations_date" ON "public"."consultations" USING "btree" ("date_consultation");


--
-- Name: idx_consultations_etablissement; Type: INDEX; Schema: public; Owner: -
--

CREATE INDEX "idx_consultations_etablissement" ON "public"."consultations" USING "btree" ("etablissement_id");


--
-- Name: idx_consultations_interne; Type: INDEX; Schema: public; Owner: -
--

CREATE INDEX "idx_consultations_interne" ON "public"."consultations" USING "btree" ("interne_id");


--
-- Name: idx_consultations_patient; Type: INDEX; Schema: public; Owner: -
--

CREATE INDEX "idx_consultations_patient" ON "public"."consultations" USING "btree" ("patient_id");


--
-- Name: idx_consultations_professionnel; Type: INDEX; Schema: public; Owner: -
--

CREATE INDEX "idx_consultations_professionnel" ON "public"."consultations" USING "btree" ("professionnel_id");


--
-- Name: idx_consultations_rendez_vous; Type: INDEX; Schema: public; Owner: -
--

CREATE INDEX "idx_consultations_rendez_vous" ON "public"."consultations" USING "btree" ("rendez_vous_id");


--
-- Name: idx_contacts_urgence_patient; Type: INDEX; Schema: public; Owner: -
--

CREATE INDEX "idx_contacts_urgence_patient" ON "public"."contacts_urgence" USING "btree" ("patient_id");


--
-- Name: idx_contacts_urgence_statut; Type: INDEX; Schema: public; Owner: -
--

CREATE INDEX "idx_contacts_urgence_statut" ON "public"."contacts_urgence" USING "btree" ("statut");


--
-- Name: idx_demande_caissier; Type: INDEX; Schema: public; Owner: -
--

CREATE INDEX "idx_demande_caissier" ON "public"."demandes_paiement" USING "btree" ("caissier_id", "statut");


--
-- Name: idx_demande_compte_etablissement; Type: INDEX; Schema: public; Owner: -
--

CREATE INDEX "idx_demande_compte_etablissement" ON "public"."demandes_compte" USING "btree" ("etablissement_id");


--
-- Name: idx_demande_compte_statut; Type: INDEX; Schema: public; Owner: -
--

CREATE INDEX "idx_demande_compte_statut" ON "public"."demandes_compte" USING "btree" ("statut");


--
-- Name: idx_demande_compte_utilisateur; Type: INDEX; Schema: public; Owner: -
--

CREATE INDEX "idx_demande_compte_utilisateur" ON "public"."demandes_compte" USING "btree" ("utilisateur_id");


--
-- Name: idx_disponibilites_ressource; Type: INDEX; Schema: public; Owner: -
--

CREATE INDEX "idx_disponibilites_ressource" ON "public"."disponibilites_ressources" USING "btree" ("ressource_id");


--
-- Name: idx_disponibilites_type; Type: INDEX; Schema: public; Owner: -
--

CREATE INDEX "idx_disponibilites_type" ON "public"."disponibilites_ressources" USING "btree" ("type");


--
-- Name: idx_documents_auteur; Type: INDEX; Schema: public; Owner: -
--

CREATE INDEX "idx_documents_auteur" ON "public"."documents_medicaux" USING "btree" ("auteur_id");


--
-- Name: idx_documents_categorie; Type: INDEX; Schema: public; Owner: -
--

CREATE INDEX "idx_documents_categorie" ON "public"."documents_medicaux" USING "btree" ("categorie");


--
-- Name: idx_documents_etablissement; Type: INDEX; Schema: public; Owner: -
--

CREATE INDEX "idx_documents_etablissement" ON "public"."documents_medicaux" USING "btree" ("etablissement_id");


--
-- Name: idx_documents_patient; Type: INDEX; Schema: public; Owner: -
--

CREATE INDEX "idx_documents_patient" ON "public"."documents_medicaux" USING "btree" ("patient_id");


--
-- Name: idx_documents_statut; Type: INDEX; Schema: public; Owner: -
--

CREATE INDEX "idx_documents_statut" ON "public"."documents_medicaux" USING "btree" ("statut");


--
-- Name: idx_dpu_patient; Type: INDEX; Schema: public; Owner: -
--

CREATE INDEX "idx_dpu_patient" ON "public"."dpu_journal_envois" USING "btree" ("patient_id");


--
-- Name: idx_dpu_ressource; Type: INDEX; Schema: public; Owner: -
--

CREATE INDEX "idx_dpu_ressource" ON "public"."dpu_journal_envois" USING "btree" ("type_ressource", "ressource_id");


--
-- Name: idx_equipement_etablissement; Type: INDEX; Schema: public; Owner: -
--

CREATE INDEX "idx_equipement_etablissement" ON "public"."equipements" USING "btree" ("etablissement_id");


--
-- Name: idx_equipement_statut; Type: INDEX; Schema: public; Owner: -
--

CREATE INDEX "idx_equipement_statut" ON "public"."equipements" USING "btree" ("statut");


--
-- Name: idx_etablissements_statut; Type: INDEX; Schema: public; Owner: -
--

CREATE INDEX "idx_etablissements_statut" ON "public"."etablissements" USING "btree" ("statut");


--
-- Name: idx_etablissements_type; Type: INDEX; Schema: public; Owner: -
--

CREATE INDEX "idx_etablissements_type" ON "public"."etablissements" USING "btree" ("type_etablissement_id");


--
-- Name: idx_examen_etablissement; Type: INDEX; Schema: public; Owner: -
--

CREATE INDEX "idx_examen_etablissement" ON "public"."examens" USING "btree" ("etablissement_id");


--
-- Name: idx_examen_patient; Type: INDEX; Schema: public; Owner: -
--

CREATE INDEX "idx_examen_patient" ON "public"."examens" USING "btree" ("patient_id");


--
-- Name: idx_examen_prescripteur; Type: INDEX; Schema: public; Owner: -
--

CREATE INDEX "idx_examen_prescripteur" ON "public"."examens" USING "btree" ("prescripteur_id");


--
-- Name: idx_examen_service; Type: INDEX; Schema: public; Owner: -
--

CREATE INDEX "idx_examen_service" ON "public"."examens" USING "btree" ("service_id");


--
-- Name: idx_examen_statut; Type: INDEX; Schema: public; Owner: -
--

CREATE INDEX "idx_examen_statut" ON "public"."examens" USING "btree" ("statut");


--
-- Name: idx_fusions_conserve; Type: INDEX; Schema: public; Owner: -
--

CREATE INDEX "idx_fusions_conserve" ON "public"."fusions_patients" USING "btree" ("patient_conserve_id");


--
-- Name: idx_fusions_fusionne; Type: INDEX; Schema: public; Owner: -
--

CREATE INDEX "idx_fusions_fusionne" ON "public"."fusions_patients" USING "btree" ("patient_fusionne_id");


--
-- Name: idx_historique_rdv_rendez_vous; Type: INDEX; Schema: public; Owner: -
--

CREATE INDEX "idx_historique_rdv_rendez_vous" ON "public"."historique_rendez_vous" USING "btree" ("rendez_vous_id");


--
-- Name: idx_historique_rdv_utilisateur; Type: INDEX; Schema: public; Owner: -
--

CREATE INDEX "idx_historique_rdv_utilisateur" ON "public"."historique_rendez_vous" USING "btree" ("utilisateur_id");


--
-- Name: idx_hospitalisations_etablissement; Type: INDEX; Schema: public; Owner: -
--

CREATE INDEX "idx_hospitalisations_etablissement" ON "public"."hospitalisations" USING "btree" ("etablissement_id");


--
-- Name: idx_hospitalisations_lit; Type: INDEX; Schema: public; Owner: -
--

CREATE INDEX "idx_hospitalisations_lit" ON "public"."hospitalisations" USING "btree" ("lit_id");


--
-- Name: idx_hospitalisations_medecin; Type: INDEX; Schema: public; Owner: -
--

CREATE INDEX "idx_hospitalisations_medecin" ON "public"."hospitalisations" USING "btree" ("medecin_id");


--
-- Name: idx_hospitalisations_patient; Type: INDEX; Schema: public; Owner: -
--

CREATE INDEX "idx_hospitalisations_patient" ON "public"."hospitalisations" USING "btree" ("patient_id");


--
-- Name: idx_hospitalisations_service; Type: INDEX; Schema: public; Owner: -
--

CREATE INDEX "idx_hospitalisations_service" ON "public"."hospitalisations" USING "btree" ("service_id");


--
-- Name: idx_hospitalisations_statut; Type: INDEX; Schema: public; Owner: -
--

CREATE INDEX "idx_hospitalisations_statut" ON "public"."hospitalisations" USING "btree" ("statut");


--
-- Name: idx_indisponibilites_periode; Type: INDEX; Schema: public; Owner: -
--

CREATE INDEX "idx_indisponibilites_periode" ON "public"."indisponibilites" USING "btree" ("date_debut", "date_fin");


--
-- Name: idx_indisponibilites_ressource; Type: INDEX; Schema: public; Owner: -
--

CREATE INDEX "idx_indisponibilites_ressource" ON "public"."indisponibilites" USING "btree" ("ressource_id");


--
-- Name: idx_jetons_rafraichissement_utilisateur; Type: INDEX; Schema: public; Owner: -
--

CREATE INDEX "idx_jetons_rafraichissement_utilisateur" ON "public"."jetons_rafraichissement" USING "btree" ("utilisateur_id");


--
-- Name: idx_journal_acces_patient; Type: INDEX; Schema: public; Owner: -
--

CREATE INDEX "idx_journal_acces_patient" ON "public"."journal_acces_dossier" USING "btree" ("patient_id");


--
-- Name: idx_journal_acces_utilisateur; Type: INDEX; Schema: public; Owner: -
--

CREATE INDEX "idx_journal_acces_utilisateur" ON "public"."journal_acces_dossier" USING "btree" ("utilisateur_id");


--
-- Name: idx_journal_envois_notification; Type: INDEX; Schema: public; Owner: -
--

CREATE INDEX "idx_journal_envois_notification" ON "public"."journal_envois_notifications" USING "btree" ("notification_id");


--
-- Name: idx_journaux_activites_created_at; Type: INDEX; Schema: public; Owner: -
--

CREATE INDEX "idx_journaux_activites_created_at" ON "public"."journaux_activites" USING "btree" ("created_at");


--
-- Name: idx_journaux_activites_module; Type: INDEX; Schema: public; Owner: -
--

CREATE INDEX "idx_journaux_activites_module" ON "public"."journaux_activites" USING "btree" ("module");


--
-- Name: idx_journaux_activites_utilisateur; Type: INDEX; Schema: public; Owner: -
--

CREATE INDEX "idx_journaux_activites_utilisateur" ON "public"."journaux_activites" USING "btree" ("utilisateur_id");


--
-- Name: idx_liste_attente_etablissement; Type: INDEX; Schema: public; Owner: -
--

CREATE INDEX "idx_liste_attente_etablissement" ON "public"."liste_attente" USING "btree" ("etablissement_id");


--
-- Name: idx_liste_attente_patient; Type: INDEX; Schema: public; Owner: -
--

CREATE INDEX "idx_liste_attente_patient" ON "public"."liste_attente" USING "btree" ("patient_id");


--
-- Name: idx_liste_attente_professionnel; Type: INDEX; Schema: public; Owner: -
--

CREATE INDEX "idx_liste_attente_professionnel" ON "public"."liste_attente" USING "btree" ("professionnel_ressource_id");


--
-- Name: idx_liste_attente_statut; Type: INDEX; Schema: public; Owner: -
--

CREATE INDEX "idx_liste_attente_statut" ON "public"."liste_attente" USING "btree" ("statut");


--
-- Name: idx_lits_chambre; Type: INDEX; Schema: public; Owner: -
--

CREATE INDEX "idx_lits_chambre" ON "public"."lits" USING "btree" ("chambre_id");


--
-- Name: idx_lits_statut; Type: INDEX; Schema: public; Owner: -
--

CREATE INDEX "idx_lits_statut" ON "public"."lits" USING "btree" ("statut");


--
-- Name: idx_matrice_rbac_role; Type: INDEX; Schema: public; Owner: -
--

CREATE INDEX "idx_matrice_rbac_role" ON "public"."matrice_rbac" USING "btree" ("role_id");


--
-- Name: idx_medicaments_ordonnance_ordonnance; Type: INDEX; Schema: public; Owner: -
--

CREATE INDEX "idx_medicaments_ordonnance_ordonnance" ON "public"."medicaments_ordonnance" USING "btree" ("ordonnance_id");


--
-- Name: idx_medicaments_ordonnance_referentiel; Type: INDEX; Schema: public; Owner: -
--

CREATE INDEX "idx_medicaments_ordonnance_referentiel" ON "public"."medicaments_ordonnance" USING "btree" ("referentiel_medicament_id");


--
-- Name: idx_mouvement_article; Type: INDEX; Schema: public; Owner: -
--

CREATE INDEX "idx_mouvement_article" ON "public"."mouvements_stock" USING "btree" ("article_id");


--
-- Name: idx_mouvement_etablissement; Type: INDEX; Schema: public; Owner: -
--

CREATE INDEX "idx_mouvement_etablissement" ON "public"."mouvements_stock" USING "btree" ("etablissement_id");


--
-- Name: idx_nettoyage_equipement; Type: INDEX; Schema: public; Owner: -
--

CREATE INDEX "idx_nettoyage_equipement" ON "public"."nettoyages_equipement" USING "btree" ("equipement_id");


--
-- Name: idx_notifications_statut; Type: INDEX; Schema: public; Owner: -
--

CREATE INDEX "idx_notifications_statut" ON "public"."notifications" USING "btree" ("statut");


--
-- Name: idx_notifications_utilisateur; Type: INDEX; Schema: public; Owner: -
--

CREATE INDEX "idx_notifications_utilisateur" ON "public"."notifications" USING "btree" ("utilisateur_id");


--
-- Name: idx_notifp_patient; Type: INDEX; Schema: public; Owner: -
--

CREATE INDEX "idx_notifp_patient" ON "public"."notifications_patients" USING "btree" ("patient_id", "statut", "deleted_at");


--
-- Name: idx_notifp_reference; Type: INDEX; Schema: public; Owner: -
--

CREATE INDEX "idx_notifp_reference" ON "public"."notifications_patients" USING "btree" ("patient_id", "reference_type", "reference_id", "type");


--
-- Name: idx_ordonnances_consultation; Type: INDEX; Schema: public; Owner: -
--

CREATE INDEX "idx_ordonnances_consultation" ON "public"."ordonnances" USING "btree" ("consultation_id");


--
-- Name: idx_ordonnances_etablissement; Type: INDEX; Schema: public; Owner: -
--

CREATE INDEX "idx_ordonnances_etablissement" ON "public"."ordonnances" USING "btree" ("etablissement_id");


--
-- Name: idx_ordonnances_origine; Type: INDEX; Schema: public; Owner: -
--

CREATE INDEX "idx_ordonnances_origine" ON "public"."ordonnances" USING "btree" ("ordonnance_origine_id");


--
-- Name: idx_ordonnances_patient; Type: INDEX; Schema: public; Owner: -
--

CREATE INDEX "idx_ordonnances_patient" ON "public"."ordonnances" USING "btree" ("patient_id");


--
-- Name: idx_ordonnances_prescripteur; Type: INDEX; Schema: public; Owner: -
--

CREATE INDEX "idx_ordonnances_prescripteur" ON "public"."ordonnances" USING "btree" ("prescripteur_id");


--
-- Name: idx_patients_email_compte; Type: INDEX; Schema: public; Owner: -
--

CREATE INDEX "idx_patients_email_compte" ON "public"."patients" USING "btree" ("email");


--
-- Name: idx_patients_etablissement; Type: INDEX; Schema: public; Owner: -
--

CREATE INDEX "idx_patients_etablissement" ON "public"."patients" USING "btree" ("etablissement_id");


--
-- Name: idx_patients_google_id; Type: INDEX; Schema: public; Owner: -
--

CREATE INDEX "idx_patients_google_id" ON "public"."patients" USING "btree" ("google_id");


--
-- Name: idx_patients_medecin_referent; Type: INDEX; Schema: public; Owner: -
--

CREATE INDEX "idx_patients_medecin_referent" ON "public"."patients" USING "btree" ("medecin_referent_id");


--
-- Name: idx_patients_nom_prenom; Type: INDEX; Schema: public; Owner: -
--

CREATE INDEX "idx_patients_nom_prenom" ON "public"."patients" USING "btree" ("nom", "prenom");


--
-- Name: idx_patients_telephone; Type: INDEX; Schema: public; Owner: -
--

CREATE INDEX "idx_patients_telephone" ON "public"."patients" USING "btree" ("telephone");


--
-- Name: idx_po_chirurgien; Type: INDEX; Schema: public; Owner: -
--

CREATE INDEX "idx_po_chirurgien" ON "public"."planning_operatoire" USING "btree" ("chirurgien_id");


--
-- Name: idx_po_date; Type: INDEX; Schema: public; Owner: -
--

CREATE INDEX "idx_po_date" ON "public"."planning_operatoire" USING "btree" ("date_prevue");


--
-- Name: idx_po_etablissement; Type: INDEX; Schema: public; Owner: -
--

CREATE INDEX "idx_po_etablissement" ON "public"."planning_operatoire" USING "btree" ("etablissement_id");


--
-- Name: idx_po_patient; Type: INDEX; Schema: public; Owner: -
--

CREATE INDEX "idx_po_patient" ON "public"."planning_operatoire" USING "btree" ("patient_id");


--
-- Name: idx_po_service; Type: INDEX; Schema: public; Owner: -
--

CREATE INDEX "idx_po_service" ON "public"."planning_operatoire" USING "btree" ("service_id");


--
-- Name: idx_prealerte_etab_statut; Type: INDEX; Schema: public; Owner: -
--

CREATE INDEX "idx_prealerte_etab_statut" ON "public"."pre_alertes_urgence" USING "btree" ("etablissement_id", "statut", "deleted_at");


--
-- Name: idx_preferences_notifications_utilisateur; Type: INDEX; Schema: public; Owner: -
--

CREATE INDEX "idx_preferences_notifications_utilisateur" ON "public"."preferences_notifications" USING "btree" ("utilisateur_id");


--
-- Name: idx_rappels_rdv_rendez_vous; Type: INDEX; Schema: public; Owner: -
--

CREATE INDEX "idx_rappels_rdv_rendez_vous" ON "public"."rappels_rendez_vous" USING "btree" ("rendez_vous_id");


--
-- Name: idx_rdv_date; Type: INDEX; Schema: public; Owner: -
--

CREATE INDEX "idx_rdv_date" ON "public"."rendez_vous" USING "btree" ("date_rdv");


--
-- Name: idx_rdv_etablissement; Type: INDEX; Schema: public; Owner: -
--

CREATE INDEX "idx_rdv_etablissement" ON "public"."rendez_vous" USING "btree" ("etablissement_id");


--
-- Name: idx_rdv_patient; Type: INDEX; Schema: public; Owner: -
--

CREATE INDEX "idx_rdv_patient" ON "public"."rendez_vous" USING "btree" ("patient_id");


--
-- Name: idx_rdv_professionnel; Type: INDEX; Schema: public; Owner: -
--

CREATE INDEX "idx_rdv_professionnel" ON "public"."rendez_vous" USING "btree" ("professionnel_ressource_id");


--
-- Name: idx_rdv_salle; Type: INDEX; Schema: public; Owner: -
--

CREATE INDEX "idx_rdv_salle" ON "public"."rendez_vous" USING "btree" ("salle_ressource_id");


--
-- Name: idx_rdv_statut; Type: INDEX; Schema: public; Owner: -
--

CREATE INDEX "idx_rdv_statut" ON "public"."rendez_vous" USING "btree" ("statut");


--
-- Name: idx_referentiel_medicaments_dci; Type: INDEX; Schema: public; Owner: -
--

CREATE INDEX "idx_referentiel_medicaments_dci" ON "public"."referentiel_medicaments" USING "btree" ("dci");


--
-- Name: idx_rendez_vous_serie; Type: INDEX; Schema: public; Owner: -
--

CREATE INDEX "idx_rendez_vous_serie" ON "public"."rendez_vous" USING "btree" ("serie_id");


--
-- Name: idx_ressources_etablissement; Type: INDEX; Schema: public; Owner: -
--

CREATE INDEX "idx_ressources_etablissement" ON "public"."ressources_planifiables" USING "btree" ("etablissement_id");


--
-- Name: idx_ressources_reference; Type: INDEX; Schema: public; Owner: -
--

CREATE INDEX "idx_ressources_reference" ON "public"."ressources_planifiables" USING "btree" ("reference_id");


--
-- Name: idx_ressources_statut; Type: INDEX; Schema: public; Owner: -
--

CREATE INDEX "idx_ressources_statut" ON "public"."ressources_planifiables" USING "btree" ("statut");


--
-- Name: idx_ressources_type; Type: INDEX; Schema: public; Owner: -
--

CREATE INDEX "idx_ressources_type" ON "public"."ressources_planifiables" USING "btree" ("type");


--
-- Name: idx_services_etablissement; Type: INDEX; Schema: public; Owner: -
--

CREATE INDEX "idx_services_etablissement" ON "public"."services" USING "btree" ("etablissement_id");


--
-- Name: idx_stock_categorie; Type: INDEX; Schema: public; Owner: -
--

CREATE INDEX "idx_stock_categorie" ON "public"."stock_articles" USING "btree" ("categorie");


--
-- Name: idx_stock_etablissement; Type: INDEX; Schema: public; Owner: -
--

CREATE INDEX "idx_stock_etablissement" ON "public"."stock_articles" USING "btree" ("etablissement_id");


--
-- Name: idx_tentatives_created_at; Type: INDEX; Schema: public; Owner: -
--

CREATE INDEX "idx_tentatives_created_at" ON "public"."tentatives_connexion" USING "btree" ("created_at");


--
-- Name: idx_tentatives_email; Type: INDEX; Schema: public; Owner: -
--

CREATE INDEX "idx_tentatives_email" ON "public"."tentatives_connexion" USING "btree" ("email");


--
-- Name: idx_tentatives_ip; Type: INDEX; Schema: public; Owner: -
--

CREATE INDEX "idx_tentatives_ip" ON "public"."tentatives_connexion" USING "btree" ("ip");


--
-- Name: idx_tickets_consultation; Type: INDEX; Schema: public; Owner: -
--

CREATE INDEX "idx_tickets_consultation" ON "public"."tickets_admission" USING "btree" ("consultation_id");


--
-- Name: idx_tickets_etablissement; Type: INDEX; Schema: public; Owner: -
--

CREATE INDEX "idx_tickets_etablissement" ON "public"."tickets_admission" USING "btree" ("etablissement_id");


--
-- Name: idx_tickets_patient; Type: INDEX; Schema: public; Owner: -
--

CREATE INDEX "idx_tickets_patient" ON "public"."tickets_admission" USING "btree" ("patient_id");


--
-- Name: idx_tickets_rdv; Type: INDEX; Schema: public; Owner: -
--

CREATE INDEX "idx_tickets_rdv" ON "public"."tickets_admission" USING "btree" ("rendez_vous_id");


--
-- Name: idx_traitements_etablissement; Type: INDEX; Schema: public; Owner: -
--

CREATE INDEX "idx_traitements_etablissement" ON "public"."traitements" USING "btree" ("etablissement_id");


--
-- Name: idx_traitements_infirmier; Type: INDEX; Schema: public; Owner: -
--

CREATE INDEX "idx_traitements_infirmier" ON "public"."traitements" USING "btree" ("infirmier_referent_id");


--
-- Name: idx_traitements_medecin; Type: INDEX; Schema: public; Owner: -
--

CREATE INDEX "idx_traitements_medecin" ON "public"."traitements" USING "btree" ("medecin_id");


--
-- Name: idx_traitements_patient; Type: INDEX; Schema: public; Owner: -
--

CREATE INDEX "idx_traitements_patient" ON "public"."traitements" USING "btree" ("patient_id");


--
-- Name: idx_traitements_statut; Type: INDEX; Schema: public; Owner: -
--

CREATE INDEX "idx_traitements_statut" ON "public"."traitements" USING "btree" ("statut");


--
-- Name: idx_transferts_destinataire; Type: INDEX; Schema: public; Owner: -
--

CREATE INDEX "idx_transferts_destinataire" ON "public"."transferts_dossiers" USING "btree" ("etablissement_destinataire_id");


--
-- Name: idx_transferts_patient; Type: INDEX; Schema: public; Owner: -
--

CREATE INDEX "idx_transferts_patient" ON "public"."transferts_dossiers" USING "btree" ("patient_id");


--
-- Name: idx_transferts_source; Type: INDEX; Schema: public; Owner: -
--

CREATE INDEX "idx_transferts_source" ON "public"."transferts_dossiers" USING "btree" ("etablissement_source_id");


--
-- Name: idx_transferts_statut; Type: INDEX; Schema: public; Owner: -
--

CREATE INDEX "idx_transferts_statut" ON "public"."transferts_dossiers" USING "btree" ("statut");


--
-- Name: idx_urgences_etablissement; Type: INDEX; Schema: public; Owner: -
--

CREATE INDEX "idx_urgences_etablissement" ON "public"."passages_urgences" USING "btree" ("etablissement_id");


--
-- Name: idx_urgences_hospitalisation; Type: INDEX; Schema: public; Owner: -
--

CREATE INDEX "idx_urgences_hospitalisation" ON "public"."passages_urgences" USING "btree" ("hospitalisation_id");


--
-- Name: idx_urgences_lit; Type: INDEX; Schema: public; Owner: -
--

CREATE INDEX "idx_urgences_lit" ON "public"."passages_urgences" USING "btree" ("lit_id");


--
-- Name: idx_urgences_medecin; Type: INDEX; Schema: public; Owner: -
--

CREATE INDEX "idx_urgences_medecin" ON "public"."passages_urgences" USING "btree" ("medecin_id");


--
-- Name: idx_urgences_patient; Type: INDEX; Schema: public; Owner: -
--

CREATE INDEX "idx_urgences_patient" ON "public"."passages_urgences" USING "btree" ("patient_id");


--
-- Name: idx_urgences_statut; Type: INDEX; Schema: public; Owner: -
--

CREATE INDEX "idx_urgences_statut" ON "public"."passages_urgences" USING "btree" ("statut");


--
-- Name: idx_urgences_triage_par; Type: INDEX; Schema: public; Owner: -
--

CREATE INDEX "idx_urgences_triage_par" ON "public"."passages_urgences" USING "btree" ("triage_par");


--
-- Name: idx_us_service; Type: INDEX; Schema: public; Owner: -
--

CREATE INDEX "idx_us_service" ON "public"."utilisateur_services" USING "btree" ("service_id");


--
-- Name: idx_us_utilisateur; Type: INDEX; Schema: public; Owner: -
--

CREATE INDEX "idx_us_utilisateur" ON "public"."utilisateur_services" USING "btree" ("utilisateur_id");


--
-- Name: idx_utilisateurs_etablissement; Type: INDEX; Schema: public; Owner: -
--

CREATE INDEX "idx_utilisateurs_etablissement" ON "public"."utilisateurs" USING "btree" ("etablissement_id");


--
-- Name: idx_utilisateurs_role; Type: INDEX; Schema: public; Owner: -
--

CREATE INDEX "idx_utilisateurs_role" ON "public"."utilisateurs" USING "btree" ("role_id");


--
-- Name: idx_vaccinations_etablissement; Type: INDEX; Schema: public; Owner: -
--

CREATE INDEX "idx_vaccinations_etablissement" ON "public"."vaccinations" USING "btree" ("etablissement_id");


--
-- Name: idx_vaccinations_patient; Type: INDEX; Schema: public; Owner: -
--

CREATE INDEX "idx_vaccinations_patient" ON "public"."vaccinations" USING "btree" ("patient_id");


--
-- Name: idx_vaccinations_professionnel; Type: INDEX; Schema: public; Owner: -
--

CREATE INDEX "idx_vaccinations_professionnel" ON "public"."vaccinations" USING "btree" ("professionnel_id");


--
-- Name: idx_vaccinations_statut; Type: INDEX; Schema: public; Owner: -
--

CREATE INDEX "idx_vaccinations_statut" ON "public"."vaccinations" USING "btree" ("statut");


--
-- Name: idx_versions_consultations_consultation; Type: INDEX; Schema: public; Owner: -
--

CREATE INDEX "idx_versions_consultations_consultation" ON "public"."versions_consultations" USING "btree" ("consultation_id");


--
-- Name: idx_versions_consultations_utilisateur; Type: INDEX; Schema: public; Owner: -
--

CREATE INDEX "idx_versions_consultations_utilisateur" ON "public"."versions_consultations" USING "btree" ("utilisateur_id");


--
-- Name: actes_traitement fk_actes_traitement; Type: FK CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY "public"."actes_traitement"
    ADD CONSTRAINT "fk_actes_traitement" FOREIGN KEY ("traitement_id") REFERENCES "public"."traitements"("id");


--
-- Name: administrations_traitement fk_administrations_acte; Type: FK CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY "public"."administrations_traitement"
    ADD CONSTRAINT "fk_administrations_acte" FOREIGN KEY ("acte_id") REFERENCES "public"."actes_traitement"("id");


--
-- Name: administrations_traitement fk_administrations_auteur; Type: FK CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY "public"."administrations_traitement"
    ADD CONSTRAINT "fk_administrations_auteur" FOREIGN KEY ("administre_par") REFERENCES "public"."utilisateurs"("id");


--
-- Name: administrations_traitement fk_administrations_traitement; Type: FK CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY "public"."administrations_traitement"
    ADD CONSTRAINT "fk_administrations_traitement" FOREIGN KEY ("traitement_id") REFERENCES "public"."traitements"("id");


--
-- Name: allergies fk_allergies_medecin; Type: FK CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY "public"."allergies"
    ADD CONSTRAINT "fk_allergies_medecin" FOREIGN KEY ("medecin_declarant_id") REFERENCES "public"."utilisateurs"("id");


--
-- Name: allergies fk_allergies_patient; Type: FK CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY "public"."allergies"
    ADD CONSTRAINT "fk_allergies_patient" FOREIGN KEY ("patient_id") REFERENCES "public"."patients"("id");


--
-- Name: antecedents fk_antecedents_consultation; Type: FK CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY "public"."antecedents"
    ADD CONSTRAINT "fk_antecedents_consultation" FOREIGN KEY ("consultation_id") REFERENCES "public"."consultations"("id");


--
-- Name: antecedents fk_antecedents_patient; Type: FK CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY "public"."antecedents"
    ADD CONSTRAINT "fk_antecedents_patient" FOREIGN KEY ("patient_id") REFERENCES "public"."patients"("id");


--
-- Name: assurances_patient fk_assurances_patient; Type: FK CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY "public"."assurances_patient"
    ADD CONSTRAINT "fk_assurances_patient" FOREIGN KEY ("patient_id") REFERENCES "public"."patients"("id");


--
-- Name: cartes_patients fk_cartes_patient; Type: FK CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY "public"."cartes_patients"
    ADD CONSTRAINT "fk_cartes_patient" FOREIGN KEY ("patient_id") REFERENCES "public"."patients"("id");


--
-- Name: chambres fk_chambres_etablissement; Type: FK CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY "public"."chambres"
    ADD CONSTRAINT "fk_chambres_etablissement" FOREIGN KEY ("etablissement_id") REFERENCES "public"."etablissements"("id");


--
-- Name: chambres fk_chambres_service; Type: FK CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY "public"."chambres"
    ADD CONSTRAINT "fk_chambres_service" FOREIGN KEY ("service_id") REFERENCES "public"."services"("id");


--
-- Name: consultations fk_consultations_etablissement; Type: FK CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY "public"."consultations"
    ADD CONSTRAINT "fk_consultations_etablissement" FOREIGN KEY ("etablissement_id") REFERENCES "public"."etablissements"("id");


--
-- Name: consultations fk_consultations_interne; Type: FK CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY "public"."consultations"
    ADD CONSTRAINT "fk_consultations_interne" FOREIGN KEY ("interne_id") REFERENCES "public"."utilisateurs"("id");


--
-- Name: consultations fk_consultations_patient; Type: FK CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY "public"."consultations"
    ADD CONSTRAINT "fk_consultations_patient" FOREIGN KEY ("patient_id") REFERENCES "public"."patients"("id");


--
-- Name: consultations fk_consultations_professionnel; Type: FK CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY "public"."consultations"
    ADD CONSTRAINT "fk_consultations_professionnel" FOREIGN KEY ("professionnel_id") REFERENCES "public"."utilisateurs"("id");


--
-- Name: consultations fk_consultations_rendez_vous; Type: FK CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY "public"."consultations"
    ADD CONSTRAINT "fk_consultations_rendez_vous" FOREIGN KEY ("rendez_vous_id") REFERENCES "public"."rendez_vous"("id");


--
-- Name: contacts_urgence fk_contacts_urgence_patient; Type: FK CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY "public"."contacts_urgence"
    ADD CONSTRAINT "fk_contacts_urgence_patient" FOREIGN KEY ("patient_id") REFERENCES "public"."patients"("id");


--
-- Name: demandes_compte fk_demande_compte_utilisateur; Type: FK CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY "public"."demandes_compte"
    ADD CONSTRAINT "fk_demande_compte_utilisateur" FOREIGN KEY ("utilisateur_id") REFERENCES "public"."utilisateurs"("id");


--
-- Name: disponibilites_ressources fk_disponibilites_ressource; Type: FK CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY "public"."disponibilites_ressources"
    ADD CONSTRAINT "fk_disponibilites_ressource" FOREIGN KEY ("ressource_id") REFERENCES "public"."ressources_planifiables"("id");


--
-- Name: documents_medicaux fk_documents_auteur; Type: FK CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY "public"."documents_medicaux"
    ADD CONSTRAINT "fk_documents_auteur" FOREIGN KEY ("auteur_id") REFERENCES "public"."utilisateurs"("id");


--
-- Name: documents_medicaux fk_documents_etablissement; Type: FK CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY "public"."documents_medicaux"
    ADD CONSTRAINT "fk_documents_etablissement" FOREIGN KEY ("etablissement_id") REFERENCES "public"."etablissements"("id");


--
-- Name: documents_medicaux fk_documents_patient; Type: FK CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY "public"."documents_medicaux"
    ADD CONSTRAINT "fk_documents_patient" FOREIGN KEY ("patient_id") REFERENCES "public"."patients"("id");


--
-- Name: etablissements fk_etablissements_type; Type: FK CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY "public"."etablissements"
    ADD CONSTRAINT "fk_etablissements_type" FOREIGN KEY ("type_etablissement_id") REFERENCES "public"."types_etablissement"("id");


--
-- Name: examens fk_examen_patient; Type: FK CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY "public"."examens"
    ADD CONSTRAINT "fk_examen_patient" FOREIGN KEY ("patient_id") REFERENCES "public"."patients"("id");


--
-- Name: fusions_patients fk_fusions_conserve; Type: FK CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY "public"."fusions_patients"
    ADD CONSTRAINT "fk_fusions_conserve" FOREIGN KEY ("patient_conserve_id") REFERENCES "public"."patients"("id");


--
-- Name: fusions_patients fk_fusions_effectue_par; Type: FK CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY "public"."fusions_patients"
    ADD CONSTRAINT "fk_fusions_effectue_par" FOREIGN KEY ("effectue_par") REFERENCES "public"."utilisateurs"("id");


--
-- Name: fusions_patients fk_fusions_fusionne; Type: FK CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY "public"."fusions_patients"
    ADD CONSTRAINT "fk_fusions_fusionne" FOREIGN KEY ("patient_fusionne_id") REFERENCES "public"."patients"("id");


--
-- Name: historique_rendez_vous fk_historique_rdv_rendez_vous; Type: FK CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY "public"."historique_rendez_vous"
    ADD CONSTRAINT "fk_historique_rdv_rendez_vous" FOREIGN KEY ("rendez_vous_id") REFERENCES "public"."rendez_vous"("id");


--
-- Name: historique_rendez_vous fk_historique_rdv_utilisateur; Type: FK CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY "public"."historique_rendez_vous"
    ADD CONSTRAINT "fk_historique_rdv_utilisateur" FOREIGN KEY ("utilisateur_id") REFERENCES "public"."utilisateurs"("id");


--
-- Name: hospitalisations fk_hospitalisations_etablissement; Type: FK CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY "public"."hospitalisations"
    ADD CONSTRAINT "fk_hospitalisations_etablissement" FOREIGN KEY ("etablissement_id") REFERENCES "public"."etablissements"("id");


--
-- Name: hospitalisations fk_hospitalisations_lit; Type: FK CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY "public"."hospitalisations"
    ADD CONSTRAINT "fk_hospitalisations_lit" FOREIGN KEY ("lit_id") REFERENCES "public"."lits"("id");


--
-- Name: hospitalisations fk_hospitalisations_medecin; Type: FK CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY "public"."hospitalisations"
    ADD CONSTRAINT "fk_hospitalisations_medecin" FOREIGN KEY ("medecin_id") REFERENCES "public"."utilisateurs"("id");


--
-- Name: hospitalisations fk_hospitalisations_patient; Type: FK CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY "public"."hospitalisations"
    ADD CONSTRAINT "fk_hospitalisations_patient" FOREIGN KEY ("patient_id") REFERENCES "public"."patients"("id");


--
-- Name: hospitalisations fk_hospitalisations_service; Type: FK CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY "public"."hospitalisations"
    ADD CONSTRAINT "fk_hospitalisations_service" FOREIGN KEY ("service_id") REFERENCES "public"."services"("id");


--
-- Name: indisponibilites fk_indisponibilites_ressource; Type: FK CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY "public"."indisponibilites"
    ADD CONSTRAINT "fk_indisponibilites_ressource" FOREIGN KEY ("ressource_id") REFERENCES "public"."ressources_planifiables"("id");


--
-- Name: jetons_rafraichissement fk_jetons_rafraichissement_utilisateur; Type: FK CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY "public"."jetons_rafraichissement"
    ADD CONSTRAINT "fk_jetons_rafraichissement_utilisateur" FOREIGN KEY ("utilisateur_id") REFERENCES "public"."utilisateurs"("id");


--
-- Name: journal_acces_dossier fk_journal_acces_patient; Type: FK CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY "public"."journal_acces_dossier"
    ADD CONSTRAINT "fk_journal_acces_patient" FOREIGN KEY ("patient_id") REFERENCES "public"."patients"("id");


--
-- Name: journal_acces_dossier fk_journal_acces_utilisateur; Type: FK CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY "public"."journal_acces_dossier"
    ADD CONSTRAINT "fk_journal_acces_utilisateur" FOREIGN KEY ("utilisateur_id") REFERENCES "public"."utilisateurs"("id");


--
-- Name: journal_envois_notifications fk_journal_envois_notification; Type: FK CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY "public"."journal_envois_notifications"
    ADD CONSTRAINT "fk_journal_envois_notification" FOREIGN KEY ("notification_id") REFERENCES "public"."notifications"("id");


--
-- Name: journaux_activites fk_journaux_activites_utilisateur; Type: FK CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY "public"."journaux_activites"
    ADD CONSTRAINT "fk_journaux_activites_utilisateur" FOREIGN KEY ("utilisateur_id") REFERENCES "public"."utilisateurs"("id");


--
-- Name: liste_attente fk_liste_attente_etablissement; Type: FK CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY "public"."liste_attente"
    ADD CONSTRAINT "fk_liste_attente_etablissement" FOREIGN KEY ("etablissement_id") REFERENCES "public"."etablissements"("id");


--
-- Name: liste_attente fk_liste_attente_patient; Type: FK CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY "public"."liste_attente"
    ADD CONSTRAINT "fk_liste_attente_patient" FOREIGN KEY ("patient_id") REFERENCES "public"."patients"("id");


--
-- Name: liste_attente fk_liste_attente_professionnel; Type: FK CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY "public"."liste_attente"
    ADD CONSTRAINT "fk_liste_attente_professionnel" FOREIGN KEY ("professionnel_ressource_id") REFERENCES "public"."ressources_planifiables"("id");


--
-- Name: lits fk_lits_chambre; Type: FK CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY "public"."lits"
    ADD CONSTRAINT "fk_lits_chambre" FOREIGN KEY ("chambre_id") REFERENCES "public"."chambres"("id");


--
-- Name: matrice_rbac fk_matrice_rbac_role; Type: FK CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY "public"."matrice_rbac"
    ADD CONSTRAINT "fk_matrice_rbac_role" FOREIGN KEY ("role_id") REFERENCES "public"."roles"("id");


--
-- Name: medicaments_ordonnance fk_medicaments_ordonnance_ordonnance; Type: FK CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY "public"."medicaments_ordonnance"
    ADD CONSTRAINT "fk_medicaments_ordonnance_ordonnance" FOREIGN KEY ("ordonnance_id") REFERENCES "public"."ordonnances"("id");


--
-- Name: medicaments_ordonnance fk_medicaments_ordonnance_referentiel; Type: FK CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY "public"."medicaments_ordonnance"
    ADD CONSTRAINT "fk_medicaments_ordonnance_referentiel" FOREIGN KEY ("referentiel_medicament_id") REFERENCES "public"."referentiel_medicaments"("id");


--
-- Name: mouvements_stock fk_mouvement_article; Type: FK CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY "public"."mouvements_stock"
    ADD CONSTRAINT "fk_mouvement_article" FOREIGN KEY ("article_id") REFERENCES "public"."stock_articles"("id");


--
-- Name: nettoyages_equipement fk_nettoyage_equipement; Type: FK CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY "public"."nettoyages_equipement"
    ADD CONSTRAINT "fk_nettoyage_equipement" FOREIGN KEY ("equipement_id") REFERENCES "public"."equipements"("id");


--
-- Name: notifications fk_notifications_utilisateur; Type: FK CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY "public"."notifications"
    ADD CONSTRAINT "fk_notifications_utilisateur" FOREIGN KEY ("utilisateur_id") REFERENCES "public"."utilisateurs"("id");


--
-- Name: notifications_patients fk_notifp_patient; Type: FK CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY "public"."notifications_patients"
    ADD CONSTRAINT "fk_notifp_patient" FOREIGN KEY ("patient_id") REFERENCES "public"."patients"("id");


--
-- Name: ordonnances fk_ordonnances_consultation; Type: FK CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY "public"."ordonnances"
    ADD CONSTRAINT "fk_ordonnances_consultation" FOREIGN KEY ("consultation_id") REFERENCES "public"."consultations"("id");


--
-- Name: ordonnances fk_ordonnances_etablissement; Type: FK CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY "public"."ordonnances"
    ADD CONSTRAINT "fk_ordonnances_etablissement" FOREIGN KEY ("etablissement_id") REFERENCES "public"."etablissements"("id");


--
-- Name: ordonnances fk_ordonnances_origine; Type: FK CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY "public"."ordonnances"
    ADD CONSTRAINT "fk_ordonnances_origine" FOREIGN KEY ("ordonnance_origine_id") REFERENCES "public"."ordonnances"("id");


--
-- Name: ordonnances fk_ordonnances_patient; Type: FK CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY "public"."ordonnances"
    ADD CONSTRAINT "fk_ordonnances_patient" FOREIGN KEY ("patient_id") REFERENCES "public"."patients"("id");


--
-- Name: ordonnances fk_ordonnances_prescripteur; Type: FK CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY "public"."ordonnances"
    ADD CONSTRAINT "fk_ordonnances_prescripteur" FOREIGN KEY ("prescripteur_id") REFERENCES "public"."utilisateurs"("id");


--
-- Name: patients fk_patients_etablissement; Type: FK CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY "public"."patients"
    ADD CONSTRAINT "fk_patients_etablissement" FOREIGN KEY ("etablissement_id") REFERENCES "public"."etablissements"("id");


--
-- Name: patients fk_patients_medecin_referent; Type: FK CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY "public"."patients"
    ADD CONSTRAINT "fk_patients_medecin_referent" FOREIGN KEY ("medecin_referent_id") REFERENCES "public"."utilisateurs"("id");


--
-- Name: planning_operatoire fk_po_chirurgien; Type: FK CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY "public"."planning_operatoire"
    ADD CONSTRAINT "fk_po_chirurgien" FOREIGN KEY ("chirurgien_id") REFERENCES "public"."utilisateurs"("id");


--
-- Name: planning_operatoire fk_po_etablissement; Type: FK CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY "public"."planning_operatoire"
    ADD CONSTRAINT "fk_po_etablissement" FOREIGN KEY ("etablissement_id") REFERENCES "public"."etablissements"("id");


--
-- Name: planning_operatoire fk_po_organisateur; Type: FK CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY "public"."planning_operatoire"
    ADD CONSTRAINT "fk_po_organisateur" FOREIGN KEY ("organisateur_id") REFERENCES "public"."utilisateurs"("id");


--
-- Name: planning_operatoire fk_po_patient; Type: FK CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY "public"."planning_operatoire"
    ADD CONSTRAINT "fk_po_patient" FOREIGN KEY ("patient_id") REFERENCES "public"."patients"("id");


--
-- Name: planning_operatoire fk_po_service; Type: FK CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY "public"."planning_operatoire"
    ADD CONSTRAINT "fk_po_service" FOREIGN KEY ("service_id") REFERENCES "public"."services"("id");


--
-- Name: pre_alertes_urgence fk_prealerte_etab; Type: FK CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY "public"."pre_alertes_urgence"
    ADD CONSTRAINT "fk_prealerte_etab" FOREIGN KEY ("etablissement_id") REFERENCES "public"."etablissements"("id");


--
-- Name: pre_alertes_urgence fk_prealerte_user; Type: FK CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY "public"."pre_alertes_urgence"
    ADD CONSTRAINT "fk_prealerte_user" FOREIGN KEY ("cree_par") REFERENCES "public"."utilisateurs"("id");


--
-- Name: preferences_notifications fk_preferences_notifications_utilisateur; Type: FK CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY "public"."preferences_notifications"
    ADD CONSTRAINT "fk_preferences_notifications_utilisateur" FOREIGN KEY ("utilisateur_id") REFERENCES "public"."utilisateurs"("id");


--
-- Name: rappels_rendez_vous fk_rappels_rdv_rendez_vous; Type: FK CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY "public"."rappels_rendez_vous"
    ADD CONSTRAINT "fk_rappels_rdv_rendez_vous" FOREIGN KEY ("rendez_vous_id") REFERENCES "public"."rendez_vous"("id");


--
-- Name: rendez_vous fk_rdv_etablissement; Type: FK CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY "public"."rendez_vous"
    ADD CONSTRAINT "fk_rdv_etablissement" FOREIGN KEY ("etablissement_id") REFERENCES "public"."etablissements"("id");


--
-- Name: rendez_vous fk_rdv_patient; Type: FK CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY "public"."rendez_vous"
    ADD CONSTRAINT "fk_rdv_patient" FOREIGN KEY ("patient_id") REFERENCES "public"."patients"("id");


--
-- Name: rendez_vous fk_rdv_professionnel; Type: FK CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY "public"."rendez_vous"
    ADD CONSTRAINT "fk_rdv_professionnel" FOREIGN KEY ("professionnel_ressource_id") REFERENCES "public"."ressources_planifiables"("id");


--
-- Name: rendez_vous fk_rdv_salle; Type: FK CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY "public"."rendez_vous"
    ADD CONSTRAINT "fk_rdv_salle" FOREIGN KEY ("salle_ressource_id") REFERENCES "public"."ressources_planifiables"("id");


--
-- Name: rendez_vous fk_rendez_vous_serie; Type: FK CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY "public"."rendez_vous"
    ADD CONSTRAINT "fk_rendez_vous_serie" FOREIGN KEY ("serie_id") REFERENCES "public"."rendez_vous"("id");


--
-- Name: ressources_planifiables fk_ressources_etablissement; Type: FK CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY "public"."ressources_planifiables"
    ADD CONSTRAINT "fk_ressources_etablissement" FOREIGN KEY ("etablissement_id") REFERENCES "public"."etablissements"("id");


--
-- Name: ressources_planifiables fk_ressources_reference; Type: FK CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY "public"."ressources_planifiables"
    ADD CONSTRAINT "fk_ressources_reference" FOREIGN KEY ("reference_id") REFERENCES "public"."utilisateurs"("id");


--
-- Name: services fk_services_etablissement; Type: FK CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY "public"."services"
    ADD CONSTRAINT "fk_services_etablissement" FOREIGN KEY ("etablissement_id") REFERENCES "public"."etablissements"("id");


--
-- Name: tickets_admission fk_tickets_encaisse_par; Type: FK CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY "public"."tickets_admission"
    ADD CONSTRAINT "fk_tickets_encaisse_par" FOREIGN KEY ("encaisse_par") REFERENCES "public"."utilisateurs"("id");


--
-- Name: tickets_admission fk_tickets_etablissement; Type: FK CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY "public"."tickets_admission"
    ADD CONSTRAINT "fk_tickets_etablissement" FOREIGN KEY ("etablissement_id") REFERENCES "public"."etablissements"("id");


--
-- Name: tickets_admission fk_tickets_patient; Type: FK CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY "public"."tickets_admission"
    ADD CONSTRAINT "fk_tickets_patient" FOREIGN KEY ("patient_id") REFERENCES "public"."patients"("id");


--
-- Name: tickets_admission fk_tickets_rdv; Type: FK CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY "public"."tickets_admission"
    ADD CONSTRAINT "fk_tickets_rdv" FOREIGN KEY ("rendez_vous_id") REFERENCES "public"."rendez_vous"("id");


--
-- Name: traitements fk_traitements_etablissement; Type: FK CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY "public"."traitements"
    ADD CONSTRAINT "fk_traitements_etablissement" FOREIGN KEY ("etablissement_id") REFERENCES "public"."etablissements"("id");


--
-- Name: traitements fk_traitements_infirmier; Type: FK CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY "public"."traitements"
    ADD CONSTRAINT "fk_traitements_infirmier" FOREIGN KEY ("infirmier_referent_id") REFERENCES "public"."utilisateurs"("id");


--
-- Name: traitements fk_traitements_medecin; Type: FK CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY "public"."traitements"
    ADD CONSTRAINT "fk_traitements_medecin" FOREIGN KEY ("medecin_id") REFERENCES "public"."utilisateurs"("id");


--
-- Name: traitements fk_traitements_patient; Type: FK CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY "public"."traitements"
    ADD CONSTRAINT "fk_traitements_patient" FOREIGN KEY ("patient_id") REFERENCES "public"."patients"("id");


--
-- Name: transferts_dossiers fk_transferts_demandeur; Type: FK CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY "public"."transferts_dossiers"
    ADD CONSTRAINT "fk_transferts_demandeur" FOREIGN KEY ("demande_par") REFERENCES "public"."utilisateurs"("id");


--
-- Name: transferts_dossiers fk_transferts_destinataire; Type: FK CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY "public"."transferts_dossiers"
    ADD CONSTRAINT "fk_transferts_destinataire" FOREIGN KEY ("etablissement_destinataire_id") REFERENCES "public"."etablissements"("id");


--
-- Name: transferts_dossiers fk_transferts_medecin_destinataire; Type: FK CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY "public"."transferts_dossiers"
    ADD CONSTRAINT "fk_transferts_medecin_destinataire" FOREIGN KEY ("medecin_destinataire_id") REFERENCES "public"."utilisateurs"("id");


--
-- Name: transferts_dossiers fk_transferts_patient; Type: FK CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY "public"."transferts_dossiers"
    ADD CONSTRAINT "fk_transferts_patient" FOREIGN KEY ("patient_id") REFERENCES "public"."patients"("id");


--
-- Name: transferts_dossiers fk_transferts_repondant; Type: FK CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY "public"."transferts_dossiers"
    ADD CONSTRAINT "fk_transferts_repondant" FOREIGN KEY ("repondu_par") REFERENCES "public"."utilisateurs"("id");


--
-- Name: transferts_dossiers fk_transferts_source; Type: FK CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY "public"."transferts_dossiers"
    ADD CONSTRAINT "fk_transferts_source" FOREIGN KEY ("etablissement_source_id") REFERENCES "public"."etablissements"("id");


--
-- Name: passages_urgences fk_urgences_etablissement; Type: FK CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY "public"."passages_urgences"
    ADD CONSTRAINT "fk_urgences_etablissement" FOREIGN KEY ("etablissement_id") REFERENCES "public"."etablissements"("id");


--
-- Name: passages_urgences fk_urgences_hospitalisation; Type: FK CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY "public"."passages_urgences"
    ADD CONSTRAINT "fk_urgences_hospitalisation" FOREIGN KEY ("hospitalisation_id") REFERENCES "public"."hospitalisations"("id");


--
-- Name: passages_urgences fk_urgences_lit; Type: FK CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY "public"."passages_urgences"
    ADD CONSTRAINT "fk_urgences_lit" FOREIGN KEY ("lit_id") REFERENCES "public"."lits"("id");


--
-- Name: passages_urgences fk_urgences_medecin; Type: FK CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY "public"."passages_urgences"
    ADD CONSTRAINT "fk_urgences_medecin" FOREIGN KEY ("medecin_id") REFERENCES "public"."utilisateurs"("id");


--
-- Name: passages_urgences fk_urgences_patient; Type: FK CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY "public"."passages_urgences"
    ADD CONSTRAINT "fk_urgences_patient" FOREIGN KEY ("patient_id") REFERENCES "public"."patients"("id");


--
-- Name: passages_urgences fk_urgences_triage_par; Type: FK CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY "public"."passages_urgences"
    ADD CONSTRAINT "fk_urgences_triage_par" FOREIGN KEY ("triage_par") REFERENCES "public"."utilisateurs"("id");


--
-- Name: utilisateur_services fk_us_service; Type: FK CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY "public"."utilisateur_services"
    ADD CONSTRAINT "fk_us_service" FOREIGN KEY ("service_id") REFERENCES "public"."services"("id");


--
-- Name: utilisateur_services fk_us_utilisateur; Type: FK CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY "public"."utilisateur_services"
    ADD CONSTRAINT "fk_us_utilisateur" FOREIGN KEY ("utilisateur_id") REFERENCES "public"."utilisateurs"("id");


--
-- Name: utilisateurs fk_utilisateurs_etablissement; Type: FK CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY "public"."utilisateurs"
    ADD CONSTRAINT "fk_utilisateurs_etablissement" FOREIGN KEY ("etablissement_id") REFERENCES "public"."etablissements"("id");


--
-- Name: utilisateurs fk_utilisateurs_role; Type: FK CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY "public"."utilisateurs"
    ADD CONSTRAINT "fk_utilisateurs_role" FOREIGN KEY ("role_id") REFERENCES "public"."roles"("id");


--
-- Name: vaccinations fk_vaccinations_etablissement; Type: FK CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY "public"."vaccinations"
    ADD CONSTRAINT "fk_vaccinations_etablissement" FOREIGN KEY ("etablissement_id") REFERENCES "public"."etablissements"("id");


--
-- Name: vaccinations fk_vaccinations_patient; Type: FK CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY "public"."vaccinations"
    ADD CONSTRAINT "fk_vaccinations_patient" FOREIGN KEY ("patient_id") REFERENCES "public"."patients"("id");


--
-- Name: vaccinations fk_vaccinations_professionnel; Type: FK CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY "public"."vaccinations"
    ADD CONSTRAINT "fk_vaccinations_professionnel" FOREIGN KEY ("professionnel_id") REFERENCES "public"."utilisateurs"("id");


--
-- Name: versions_consultations fk_versions_consultations_consultation; Type: FK CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY "public"."versions_consultations"
    ADD CONSTRAINT "fk_versions_consultations_consultation" FOREIGN KEY ("consultation_id") REFERENCES "public"."consultations"("id");


--
-- Name: versions_consultations fk_versions_consultations_utilisateur; Type: FK CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY "public"."versions_consultations"
    ADD CONSTRAINT "fk_versions_consultations_utilisateur" FOREIGN KEY ("utilisateur_id") REFERENCES "public"."utilisateurs"("id");


--
-- PostgreSQL database dump complete
--

CREATE TABLE "public"."jetons_rafraichissement_patients" (
    "id" BIGSERIAL NOT NULL,
    "patient_id" BIGINT NOT NULL,
    "jeton_hache" VARCHAR(64) NOT NULL,
    "expire_a" TIMESTAMPTZ NOT NULL,
    "revoque" SMALLINT NOT NULL DEFAULT 0,
    "user_agent" VARCHAR(255),
    "adresse_ip" VARCHAR(45),
    "created_at" TIMESTAMPTZ NOT NULL DEFAULT CURRENT_TIMESTAMP,
    "updated_at" TIMESTAMPTZ NOT NULL DEFAULT CURRENT_TIMESTAMP,
    CONSTRAINT "jetons_rafraichissement_patients_pkey" PRIMARY KEY ("id"),
    CONSTRAINT "jetons_rafraichissement_patients_jeton_hache_key" UNIQUE ("jeton_hache"),
    CONSTRAINT "fk_jetons_rafraichissement_patients_patient"
        FOREIGN KEY ("patient_id") REFERENCES "public"."patients" ("id")
);

CREATE INDEX "idx_jetons_rafraichissement_patients_patient"
    ON "public"."jetons_rafraichissement_patients" ("patient_id");

COMMIT;
