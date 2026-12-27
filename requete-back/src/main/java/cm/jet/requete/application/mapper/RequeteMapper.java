package cm.jet.requete.application.mapper;

/**
 * @project requete
 * @version 1.0
 * @author MENDJIJET
 * @since 24/12/2026
 */
import cm.jet.requete.application.dto.requete.RequeteDetailResponse;
import cm.jet.requete.application.dto.requete.RequeteResponse;
import cm.jet.requete.domain.model.DocumentRequete;
import cm.jet.requete.domain.model.Requete;
import java.util.List;
import org.springframework.stereotype.Component;

@Component
public class RequeteMapper {

  public RequeteResponse toSummary(Requete r) {
    return RequeteResponse.builder()
        .id(r.getId())
        .reference(r.getReference())
        .etudiantId(r.getEtudiant().getId())
        .matricule(r.getEtudiant().getMatricule())
        .etudiantNom(r.getEtudiant().getUtilisateur().getNom())
        .etudiantPrenom(r.getEtudiant().getUtilisateur().getPrenom())
        .typeDocumentCode(r.getTypeDocument().getCode())
        .typeDocumentLibelle(r.getTypeDocument().getLibelle())
        .statutCode(r.getStatut().getCode())
        .statutLibelle(r.getStatut().getLibelle())
        .statutCouleur(r.getStatut().getCouleur())
        .anneeAcademique(r.getAnneeAcademique().getLibelle())
        .formation(r.getFormation().getLibelle())
        .filiere(r.getFiliere().getLibelle())
        .niveau(r.getNiveau().getLibelle())
        .semestre(r.getSemestre() != null ? r.getSemestre().getCode() : null)
        .dateSoumission(r.getDateSoumission())
        .dateDisponibilite(r.getDateDisponibilite())
        .observationScolarite(r.getObservationScolarite())
        .observationInformatique(r.getObservationInformatique())
        .build();
  }

  public RequeteDetailResponse toDetail(Requete r) {
    List<RequeteDetailResponse.DocumentInfo> docs =
        r.getDocuments() == null
            ? List.of()
            : r.getDocuments().stream().map(this::toDocInfo).toList();

    var etu = r.getEtudiant();
    var u = etu.getUtilisateur();

    return RequeteDetailResponse.builder()
        .id(r.getId())
        .reference(r.getReference())
        .etudiantId(etu.getId())
        .matricule(etu.getMatricule())
        .etudiantNom(u.getNom())
        .etudiantPrenom(u.getPrenom())
        .etudiantEmail(u.getEmail())
        .etudiantTelephone(u.getTelephone())
        .etudiantDateNaissance(etu.getDateNaissance())
        .etudiantLieuNaissance(etu.getLieuNaissance())
        .etudiantSexe(etu.getSexe())
        .etudiantNin(etu.getNin())
        .typeDocumentCode(r.getTypeDocument().getCode())
        .typeDocumentLibelle(r.getTypeDocument().getLibelle())
        .statutCode(r.getStatut().getCode())
        .statutLibelle(r.getStatut().getLibelle())
        .statutCouleur(r.getStatut().getCouleur())
        .anneeAcademique(r.getAnneeAcademique().getLibelle())
        .formation(r.getFormation().getLibelle())
        .filiere(r.getFiliere().getLibelle())
        .niveau(r.getNiveau().getLibelle())
        .semestre(r.getSemestre() != null ? r.getSemestre().getCode() : null)
        .motif(r.getMotif())
        .commentaireEtudiant(r.getCommentaireEtudiant())
        .observationScolarite(r.getObservationScolarite())
        .observationInformatique(r.getObservationInformatique())
        .dateSoumission(r.getDateSoumission())
        .dateValidationScolarite(r.getDateValidationScolarite())
        .dateTransmissionInformatique(r.getDateTransmissionInformatique())
        .dateTraitementInformatique(r.getDateTraitementInformatique())
        .dateDisponibilite(r.getDateDisponibilite())
        .dateRetrait(r.getDateRetrait())
        .documents(docs)
        .build();
  }

  private RequeteDetailResponse.DocumentInfo toDocInfo(DocumentRequete d) {
    return RequeteDetailResponse.DocumentInfo.builder()
        .id(d.getId())
        .nomFichier(d.getNomFichier())
        .typeMime(d.getTypeMime())
        .tailleOctets(d.getTailleOctets())
        .estAdditionnel(d.getEstAdditionnel())
        .dateDepot(d.getDateDepot())
        .build();
  }
}
